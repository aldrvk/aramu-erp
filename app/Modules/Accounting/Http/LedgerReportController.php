<?php

namespace App\Modules\Accounting\Http;

use App\Http\Controllers\Controller;
use App\Kernel\AuditLog;
use App\Modules\Accounting\Actions\BuildLedgerReport;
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
}
