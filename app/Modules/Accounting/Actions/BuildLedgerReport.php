<?php

namespace App\Modules\Accounting\Actions;

use App\Kernel\GeneralLedger\GlEntry;
use App\Modules\Accounting\Enums\AccountType;
use App\Modules\Accounting\Models\Account;

/**
 * Neraca saldo, laba rugi, dan neraca ringkas yang dihitung dari gl_entries.
 */
class BuildLedgerReport
{
    /** @return array<string, mixed> */
    public function handle(): array
    {
        $sums = GlEntry::selectRaw('account_id, SUM(debit) AS debit, SUM(credit) AS credit')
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
        ];
    }
}
