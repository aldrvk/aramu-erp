<?php

use App\Models\User;
use App\Modules\Purchasing\Models\PurchaseOrder;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\PurchaseOrderSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, DemoUserSeeder::class, MasterDataSeeder::class, PurchaseOrderSeeder::class]);
    $this->as = fn (string $role) => $this->actingAs(User::where('email', "demo.{$role}@aramu.test")->firstOrFail());
});

it('memutus sesi aktif dan merotasi remember token saat akun dinonaktifkan Admin', function () {
    $staff = User::where('email', 'demo.penjualan@aramu.test')->firstOrFail();
    $oldToken = 'token-lama-123456';
    $staff->forceFill(['remember_token' => $oldToken])->save();

    DB::table('sessions')->insert([
        'id' => 'sess-test-123',
        'user_id' => $staff->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'pest',
        'payload' => base64_encode('test'),
        'last_activity' => time(),
    ]);

    ($this->as)('admin')->put("/access/users/{$staff->id}", [
        'role' => 'penjualan',
        'is_active' => false,
    ])->assertRedirect('/access');

    expect($staff->fresh()->is_active)->toBeFalse()
        ->and($staff->fresh()->remember_token)->not->toBe($oldToken)
        ->and(DB::table('sessions')->where('user_id', $staff->id)->exists())->toBeFalse();
});

it('menolak submit dan cancel dokumen dalam periode akuntansi yang sudah ditutup', function () {
    $po = PurchaseOrder::where('status', 'draft')->firstOrFail();

    ($this->as)('keuangan')->post('/ledger/close-period', ['closed_until' => '2026-11-30'])->assertRedirect('/ledger');
    expect(DB::table('accounting_periods')->value('closed_until'))->toBe('2026-11-30');

    ($this->as)('manajer')->post("/purchasing/purchase-orders/{$po->id}/submit")->assertInertiaFlash('toast.kind', 'error');
    expect($po->fresh()->status->value)->toBe('draft');

    // Setelah kunci dibuka, submit kembali berjalan.
    ($this->as)('keuangan')->post('/ledger/close-period', ['closed_until' => null])->assertRedirect('/ledger');
    ($this->as)('manajer')->post("/purchasing/purchase-orders/{$po->id}/submit")->assertInertiaFlash('toast.kind', 'success');
    expect($po->fresh()->status->value)->toBe('submitted');
});
