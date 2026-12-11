<?php

namespace App\Kernel\GeneralLedger;

use App\Kernel\Voucher;
use App\Modules\Accounting\Models\Account;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya pintu tulis ke gl_entries.
 */
final class GeneralLedger
{
    /**
     * @param  list<array{0: string, 1: string|int, 2: string|int}>  $lines  [kode akun, debit, kredit]
     */
    public function post(Voucher $voucher, array $lines): void
    {
        $accounts = Account::whereIn('code', array_column($lines, 0))->pluck('id', 'code');
        $debit = '0';
        $credit = '0';
        $rows = [];

        foreach ($lines as [$code, $lineDebit, $lineCredit]) {
            $lineDebit = bcadd((string) $lineDebit, '0', 2);
            $lineCredit = bcadd((string) $lineCredit, '0', 2);

            if (! isset($accounts[$code])) {
                throw new InvalidVoucher("Akun {$code} tidak ada.");
            }
            if (bccomp($lineDebit, '0', 2) < 0 || bccomp($lineCredit, '0', 2) < 0) {
                throw new InvalidVoucher("Nilai jurnal akun {$code} tidak boleh negatif.");
            }
            if ((bccomp($lineDebit, '0', 2) === 0) === (bccomp($lineCredit, '0', 2) === 0)) {
                throw new InvalidVoucher("Baris akun {$code} harus berisi debit saja atau kredit saja.");
            }

            $debit = bcadd($debit, $lineDebit, 2);
            $credit = bcadd($credit, $lineCredit, 2);
            $rows[] = ['account_id' => $accounts[$code], 'debit' => $lineDebit, 'credit' => $lineCredit];
        }

        if ($rows === [] || bccomp($debit, $credit, 2) !== 0) {
            throw new InvalidVoucher("Jurnal {$voucher->number} tidak seimbang: debit {$debit}, kredit {$credit}.");
        }

        DB::transaction(function () use ($voucher, $rows) {
            foreach ($rows as $row) {
                $this->write($voucher, $row, false);
            }
        });
    }

    public function has(Voucher $voucher): bool
    {
        return $this->entries($voucher)->exists();
    }

    /**
     * Menulis jurnal kebalikan dari semua baris voucher ini, dengan tanggal dari $voucher.
     */
    public function reverse(Voucher $voucher): void
    {
        DB::transaction(function () use ($voucher) {
            $entries = $this->entries($voucher)->lockForUpdate()->get();

            if ($entries->isEmpty()) {
                throw new InvalidVoucher("Voucher {$voucher->number} tidak punya jurnal.");
            }
            if ($entries->contains('is_reversal', true)) {
                throw new InvalidVoucher("Jurnal {$voucher->number} sudah dibalik.");
            }

            foreach ($entries as $entry) {
                $this->write($voucher, ['account_id' => $entry->account_id, 'debit' => $entry->credit, 'credit' => $entry->debit], true);
            }
        });
    }

    /** @return Builder<GlEntry> */
    private function entries(Voucher $voucher)
    {
        return GlEntry::where('voucher_type', $voucher->type)->where('voucher_number', $voucher->number);
    }

    /** @param array{account_id: int, debit: string, credit: string} $row */
    private function write(Voucher $voucher, array $row, bool $isReversal): void
    {
        GlEntry::create($row + [
            'voucher_type' => $voucher->type,
            'voucher_number' => $voucher->number,
            'posting_date' => $voucher->postingDate,
            'is_reversal' => $isReversal,
        ]);
    }
}
