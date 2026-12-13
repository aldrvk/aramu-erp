<?php

use App\Models\User;
use App\Modules\Inventory\Models\Batch;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->as = fn (string $role) => $this->actingAs(User::where('email', "demo.{$role}@aramu.test")->firstOrFail());
});

it('membuka halaman MRP dan Penelusuran Bets untuk peran gudang dan menolak keuangan', function () {
    ($this->as)('gudang')->get('/mrp')->assertOk();

    $batch = Batch::firstOrFail();
    ($this->as)('gudang')->get("/batch-trace?batch_id={$batch->id}")->assertOk();

    ($this->as)('keuangan')->get('/mrp')->assertForbidden();
    ($this->as)('keuangan')->get('/batch-trace')->assertForbidden();
});
