<?php

namespace App\Modules\Accounting\Actions;

use App\Kernel\Enums\DocStatus;
use App\Kernel\GeneralLedger\GlEntry;
use App\Modules\Accounting\Enums\AccountType;
use App\Modules\Accounting\Models\Account;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Sales\Models\SalesInvoice;
use Illuminate\Support\Carbon;

/**
 * Neraca saldo, laba rugi, neraca ringkas, buku besar per akun, serta umur piutang/utang dari gl_entries.
 */
class BuildLedgerReport
{
    /** @return array<string, mixed> */
    public function handle(?string $from = null, ?string $to = null, ?int $accountId = null): array
    {
        $query = GlEntry::query()
            ->when($from, fn ($q) => $q->whereDate('posting_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('posting_date', '<=', $to));

        $sums = (clone $query)
            ->selectRaw('account_id, SUM(debit) AS debit, SUM(credit) AS credit')
            ->groupBy('account_id')
            ->get()
            ->keyBy('account_id');

        $accounts = Account::orderBy('code')->get();
        $net = [];
        $trial = [];
        $debit = '0';
        $credit = '0';

        foreach ($accounts as $account) {
            $sum = $sums->get($account->id);
            $balance = $net[$account->id] = $sum ? bcsub((string) $sum->debit, (string) $sum->credit, 2) : '0';

            if (bccomp($balance, '0', 2) === 0) {
                continue;
            }

            $isDebit = bccomp($balance, '0', 2) > 0;
            $amount = ltrim($balance, '-');
            $trial[] = [
                'code' => $account->code,
                'name' => $account->name,
                'debit' => $isDebit ? (float) $amount : 0,
                'credit' => $isDebit ? 0 : (float) $amount,
            ];
            $isDebit ? $debit = bcadd($debit, $amount, 2) : $credit = bcadd($credit, $amount, 2);
        }

        $total = fn (AccountType $type) => $accounts
            ->where('account_type', $type)
            ->reduce(fn (string $sum, Account $a) => bcadd($sum, $net[$a->id], 2), '0');

        $profit = bcsub('0', bcadd($total(AccountType::Income), $total(AccountType::Expense), 2), 2);
        $liabilities = bcsub('0', $total(AccountType::Liability), 2);
        $equity = bcsub('0', $total(AccountType::Equity), 2);

        $profitLoss = $accounts
            ->filter(fn (Account $a) => in_array($a->account_type, [AccountType::Income, AccountType::Expense], true))
            ->map(fn (Account $a) => ['label' => $a->name, 'amount' => (float) bcsub('0', $net[$a->id], 2), 'strong' => false])
            ->values()
            ->push(['label' => 'Laba berjalan', 'amount' => (float) $profit, 'strong' => true]);

        return [
            'filters' => ['from' => $from ?? '', 'to' => $to ?? '', 'account_id' => $accountId],
            'accounts' => $accounts->map(fn (Account $a) => ['id' => $a->id, 'code' => $a->code, 'name' => $a->name])->values(),
            'trialBalance' => $trial,
            'totals' => ['debit' => (float) $debit, 'credit' => (float) $credit, 'balanced' => bccomp($debit, $credit, 2) === 0],
            'profitLoss' => $profitLoss->all(),
            'balanceSheet' => [
                ['label' => 'Total aset', 'amount' => (float) $total(AccountType::Asset), 'strong' => true],
                ['label' => 'Kewajiban', 'amount' => (float) $liabilities, 'strong' => false],
                ['label' => 'Modal', 'amount' => (float) $equity, 'strong' => false],
                ['label' => 'Laba berjalan', 'amount' => (float) $profit, 'strong' => false],
                ['label' => 'Kewajiban + modal + laba', 'amount' => (float) bcadd(bcadd($liabilities, $equity, 2), $profit, 2), 'strong' => true],
            ],
            'accountLedger' => $this->accountLedger($accountId, $from, $to),
            'receivableAging' => $this->receivableAging(),
            'payableAging' => $this->payableAging(),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function accountLedger(?int $accountId, ?string $from, ?string $to): array
    {
        if (! $accountId) {
            return [];
        }

        $entries = GlEntry::where('account_id', $accountId)
            ->when($from, fn ($q) => $q->whereDate('posting_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('posting_date', '<=', $to))
            ->orderBy('posting_date')
            ->orderBy('id')
            ->get();

        $running = '0.00';
        $rows = [];
        foreach ($entries as $entry) {
            $running = bcadd($running, bcsub((string) $entry->debit, (string) $entry->credit, 2), 2);
            $rows[] = [
                'id' => $entry->id,
                'date' => Carbon::parse($entry->posting_date)->toDateString(),
                'voucher' => $entry->voucher_number,
                'debit' => (float) $entry->debit,
                'credit' => (float) $entry->credit,
                'balance' => (float) $running,
                'reversal' => (bool) $entry->is_reversal,
            ];
        }

        return $rows;
    }

    /** @return list<array<string, mixed>> */
    private function receivableAging(): array
    {
        $today = today();

        return SalesInvoice::with('customer')
            ->where('status', DocStatus::Submitted)
            ->orderBy('posting_date')
            ->get()
            ->map(function (SalesInvoice $inv) use ($today) {
                $outstanding = $inv->outstanding();

                return bccomp($outstanding, '0', 2) > 0 ? [
                    'no' => $inv->number,
                    'party' => $inv->customer->name,
                    'date' => $inv->posting_date->toDateString(),
                    'days' => (int) Carbon::parse($inv->posting_date)->diffInDays($today, false),
                    'outstanding' => (float) $outstanding,
                ] : null;
            })
            ->filter()
            ->values()
            ->all();
    }

    /** @return list<array<string, mixed>> */
    private function payableAging(): array
    {
        $today = today();

        return PurchaseInvoice::with('supplier')
            ->where('status', DocStatus::Submitted)
            ->orderBy('posting_date')
            ->get()
            ->map(function (PurchaseInvoice $inv) use ($today) {
                $outstanding = $inv->outstanding();

                return bccomp($outstanding, '0', 2) > 0 ? [
                    'no' => $inv->number,
                    'party' => $inv->supplier->name,
                    'date' => $inv->posting_date->toDateString(),
                    'days' => (int) Carbon::parse($inv->posting_date)->diffInDays($today, false),
                    'outstanding' => (float) $outstanding,
                ] : null;
            })
            ->filter()
            ->values()
            ->all();
    }
}
