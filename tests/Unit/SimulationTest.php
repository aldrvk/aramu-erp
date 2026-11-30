<?php

use App\Prototype\Simulation;

beforeEach(fn () => $this->sim = new Simulation);

it('menulis jurnal seimbang untuk setiap dokumen', function () {
    foreach ($this->sim->documents() as $no => $doc) {
        $journal = $this->sim->journal($doc);
        expect(array_sum(array_column($journal, 1)))->toBe(array_sum(array_column($journal, 2)), $no);
    }
});

it('menjaga neraca saldo tetap seimbang', function () {
    expect(array_sum($this->sim->accountBalances()))->toBe(0);
});

it('tidak pernah menghasilkan saldo bets negatif', function () {
    foreach ($this->sim->balances() as $key => $balance) {
        expect($balance['qty'])->toBeGreaterThanOrEqual(0, $key);
    }
});

it('menahan bets hasil produksi di karantina sampai QC final', function () {
    expect($this->sim->quarantined())->toBe(['WJR-261120-A']);
});

it('menghitung PPN 11 persen dari DPP dengan pembulatan rupiah', function () {
    expect(Simulation::ppn(4000000))->toBe(440000)
        ->and(Simulation::ppn(45))->toBe(5);
});
