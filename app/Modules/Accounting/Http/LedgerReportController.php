<?php

namespace App\Modules\Accounting\Http;

use App\Http\Controllers\Controller;
use App\Kernel\AuditLog;
use App\Kernel\GeneralLedger\GeneralLedger;
use App\Kernel\GeneralLedger\GlEntry;
use App\Kernel\Voucher;
use App\Modules\Accounting\Actions\BuildLedgerReport;
use App\Modules\Accounting\Enums\AccountType;
use App\Modules\Accounting\Models\Account;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class LedgerReportController extends Controller
{
    public function __invoke(Request $request, BuildLedgerReport $report): Response
    {
        $this->requirePermission('ledger_report.view');

        $from = $request->string('from')->toString() ?: null;
        $to = $request->string('to')->toString() ?: null;
        $accountId = $request->integer('account_id') ?: null;
        $closedUntil = DB::table('accounting_periods')->value('closed_until');

        return Inertia::render('accounting/Ledger', $report->handle($from, $to, $accountId) + [
            'closedUntil' => $closedUntil ? (string) $closedUntil : '',
        ]);
    }

    public function closePeriod(Request $request): RedirectResponse
    {
        $this->requirePermission('ledger_report.view');

        $data = $request->validate([
            'closed_until' => ['nullable', 'date'],
        ]);

        DB::table('accounting_periods')->updateOrInsert(
            ['id' => 1],
            [
                'closed_until' => $data['closed_until'] ?: null,
                'updated_by' => $request->user()->id,
                'updated_at' => now(),
                'created_at' => now(),
            ],
        );

        $msg = $data['closed_until']
            ? "Periode akuntansi ditutup sampai {$data['closed_until']}."
            : 'Kunci periode akuntansi dibuka.';

        AuditLog::record($request->user(), 'period_closing', 'Periode Akuntansi', $msg);

        Inertia::flash('toast', ['kind' => 'success', 'message' => $msg]);

        return to_route('ledger');
    }

    public function closeYear(Request $request, GeneralLedger $ledger): RedirectResponse
    {
        $this->requirePermission('ledger_report.view');

        $data = $request->validate([
            'year' => ['required', 'integer', 'min:2020', 'max:2099'],
        ]);

        $year = (int) $data['year'];
        $voucherNo = "CLOSE-{$year}";
        $closingDate = "{$year}-12-31";

        if (GlEntry::where('voucher_type', 'year_closing')->where('voucher_number', $voucherNo)->exists()) {
            Inertia::flash('toast', ['kind' => 'error', 'message' => "Tutup buku tahun {$year} sudah pernah dijalankan."]);

            return to_route('ledger');
        }

        $accounts = Account::whereIn('account_type', [AccountType::Income, AccountType::Expense])->get();
        $sums = GlEntry::whereIn('account_id', $accounts->pluck('id'))
            ->whereDate('posting_date', '<=', $closingDate)
            ->selectRaw('account_id, SUM(debit) AS debit, SUM(credit) AS credit')
            ->groupBy('account_id')
            ->get()
            ->keyBy('account_id');

        $lines = [];
        $netProfit = '0.00';

        foreach ($accounts as $acc) {
            $sum = $sums->get($acc->id);
            $bal = $sum ? bcsub((string) $sum->debit, (string) $sum->credit, 2) : '0.00';
            if (bccomp($bal, '0', 2) === 0) {
                continue;
            }
            // Debit > Credit -> close with Credit; Credit > Debit -> close with Debit.
            if (bccomp($bal, '0', 2) > 0) {
                $lines[] = [$acc->code, 0, $bal];
                $netProfit = bcsub($netProfit, $bal, 2);
            } else {
                $amt = ltrim($bal, '-');
                $lines[] = [$acc->code, $amt, 0];
                $netProfit = bcadd($netProfit, $amt, 2);
            }
        }

        if ($lines === []) {
            Inertia::flash('toast', ['kind' => 'error', 'message' => "Tidak ada saldo pendapatan/beban untuk ditutup pada tahun {$year}."]);

            return to_route('ledger');
        }

        if (bccomp($netProfit, '0', 2) > 0) {
            $lines[] = ['3101', 0, $netProfit];
        } elseif (bccomp($netProfit, '0', 2) < 0) {
            $lines[] = ['3101', ltrim($netProfit, '-'), 0];
        }

        $ledger->post(new Voucher('year_closing', $voucherNo, $closingDate), $lines);
        AuditLog::record($request->user(), 'period_closing', $voucherNo, "Tutup buku tahunan {$year} (laba/rugi dipindah ke 3101)");

        Inertia::flash('toast', ['kind' => 'success', 'message' => "Tutup buku tahun {$year} selesai ({$voucherNo})."]);

        return to_route('ledger');
    }
}
