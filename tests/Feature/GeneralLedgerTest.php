<?php

use App\Kernel\GeneralLedger\GeneralLedger;
use App\Kernel\GeneralLedger\GlEntry;
use App\Kernel\GeneralLedger\InvalidVoucher;
use App\Kernel\Tax;
use App\Kernel\Voucher;
use Database\Seeders\MasterDataSeeder;

beforeEach(function () {
    $this->seed(MasterDataSeeder::class);
    $this->ledger = new GeneralLedger;
    $this->voucher = new Voucher('sales_invoice', 'INV-2026-00001', '2026-12-01');
});

it('menyimpan voucher yang seimbang', function () {
    $this->ledger->post($this->voucher, [['1201', '111000', 0], ['4101', 0, '100000'], ['2201', 0, Tax::ppn(100000)]]);

    expect(GlEntry::count())->toBe(3)
        ->and(GlEntry::sum('debit'))->toEqual(GlEntry::sum('credit'));
});

it('menolak voucher yang tidak valid tanpa menulis apa pun', function (array $lines) {
    expect(fn () => $this->ledger->post($this->voucher, $lines))->toThrow(InvalidVoucher::class);
    expect(GlEntry::count())->toBe(0);
})->with([
    'tidak seimbang' => [[['1201', '111000', 0], ['4101', 0, '100000']]],
    'kosong' => [[]],
    'akun tidak ada' => [[['9999', '100', 0], ['4101', 0, '100']]],
    'debit dan kredit di satu baris' => [[['1201', '100', '100']]],
    'nilai negatif' => [[['1201', '-100', 0], ['4101', 0, '-100']]],
]);

it('membalik jurnal saat batal sehingga saldo setiap akun kembali nol', function () {
    $this->ledger->post($this->voucher, [['1201', '111000', 0], ['4101', 0, '100000'], ['2201', 0, '11000']]);
    $this->ledger->reverse(new Voucher('sales_invoice', 'INV-2026-00001', '2026-12-05'));

    $net = GlEntry::selectRaw('account_id, SUM(debit) - SUM(credit) AS net')->groupBy('account_id')->pluck('net');

    expect(GlEntry::count())->toBe(6)
        ->and($net->every(fn ($value) => bccomp((string) $value, '0', 2) === 0))->toBeTrue()
        ->and(GlEntry::where('is_reversal', true)->value('posting_date')->toDateString())->toBe('2026-12-05');
});

it('menolak pembalikan kedua', function () {
    $this->ledger->post($this->voucher, [['1101', '500', 0], ['3101', 0, '500']]);
    $this->ledger->reverse($this->voucher);
    $this->ledger->reverse($this->voucher);
})->throws(InvalidVoucher::class, 'sudah dibalik');

it('tidak mengizinkan baris jurnal diubah atau dihapus', function (string $action) {
    $this->ledger->post($this->voucher, [['1101', '500', 0], ['3101', 0, '500']]);
    $entry = GlEntry::firstOrFail();

    $action === 'ubah' ? $entry->update(['debit' => '1']) : $entry->delete();
})->throws(LogicException::class)->with(['ubah', 'hapus']);

it('menghitung PPN 11 persen dari DPP dengan pembulatan rupiah', function () {
    expect(Tax::ppn(4000000))->toBe('440000.00')
        ->and(Tax::ppn(45))->toBe('5.00')
        ->and(Tax::ppn('25000'))->toBe('2750.00');
});
