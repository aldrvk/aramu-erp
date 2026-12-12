<?php

use App\Kernel\AuditLog;
use App\Models\User;
use App\Modules\Purchasing\Models\PurchaseOrder;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\PurchaseOrderSeeder;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, DemoUserSeeder::class, MasterDataSeeder::class, PurchaseOrderSeeder::class]);
    $this->as = fn (string $role) => $this->actingAs(User::where('email', "demo.{$role}@aramu.test")->firstOrFail());
});

it('mencatat submit, cancel, dan kunci periode ke audit_logs secara otomatis', function () {
    $po = PurchaseOrder::where('status', 'draft')->firstOrFail();

    ($this->as)('manajer')->post("/purchasing/purchase-orders/{$po->id}/submit")->assertRedirect();
    ($this->as)('manajer')->post("/purchasing/purchase-orders/{$po->id}/cancel")->assertRedirect();
    ($this->as)('keuangan')->post('/ledger/close-period', ['closed_until' => '2026-11-30'])->assertRedirect();

    expect(AuditLog::where('event', 'submitted')->where('subject_label', $po->number)->exists())->toBeTrue()
        ->and(AuditLog::where('event', 'cancelled')->where('subject_label', $po->number)->exists())->toBeTrue()
        ->and(AuditLog::where('event', 'period_closing')->exists())->toBeTrue();
});

it('membuka Audit Log hanya untuk peran dengan izin users.view dan bersifat append-only', function () {
    ($this->as)('manajer')->get('/audit-log')->assertOk();
    ($this->as)('admin')->get('/audit-log')->assertOk();
    ($this->as)('penjualan')->get('/audit-log')->assertForbidden();

    $log = AuditLog::firstOrFail();
    expect(fn () => $log->update(['summary' => 'diubah']))->toThrow(LogicException::class)
        ->and(fn () => $log->delete())->toThrow(LogicException::class);
});
