<?php

use App\Kernel\GeneralLedger\GlEntry;
use App\Kernel\StockLedger\StockBalance;
use App\Models\User;
use App\Modules\Inventory\Enums\BatchStatus;
use App\Modules\Inventory\Enums\ItemType;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\Item;
use App\Modules\Manufacturing\Actions\CreateBom;
use App\Modules\Manufacturing\Actions\SubmitBom;
use App\Modules\Manufacturing\Models\Bom;
use App\Modules\Manufacturing\Models\ProductionEntry;
use App\Modules\Manufacturing\Models\QualityCheck;
use App\Modules\Manufacturing\Models\WorkOrder;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\OpeningBalanceSeeder;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, DemoUserSeeder::class, MasterDataSeeder::class, OpeningBalanceSeeder::class]);

    $this->as = fn (string $role) => $this->actingAs(User::where('email', "demo.{$role}@aramu.test")->firstOrFail());
    $this->product = Item::where('item_type', ItemType::FinishedGood->value)->orderBy('code')->firstOrFail();
    $this->raw = Item::where('code', 'RM-JAHE')->firstOrFail();
    $this->pack = Item::where('code', 'PK-SACH')->firstOrFail();

    $this->makeBom = function (?array $lines = null, string $outputQty = '10') {
        $produksi = User::where('email', 'demo.produksi@aramu.test')->firstOrFail();

        return app(CreateBom::class)->handle([
            'item_id' => $this->product->id,
            'output_qty' => $outputQty,
            'posting_date' => '2026-11-20',
            'lines' => $lines ?? [
                ['item_id' => $this->raw->id, 'qty' => '2'],
                ['item_id' => $this->pack->id, 'qty' => '10'],
            ],
        ], $produksi);
    };
    $this->submitBom = fn (Bom $bom) => app(SubmitBom::class)->handle($bom, User::where('email', 'demo.manajer@aramu.test')->firstOrFail());
});

it('mengizinkan dua Perintah Produksi final dari BoM yang sama dan menolak batal BoM', function () {
    $bom = ($this->submitBom)(($this->makeBom)());

    ($this->as)('produksi')->post("/manufacturing/boms/{$bom->id}/work-orders")->assertRedirect();
    $wo1 = WorkOrder::latest('id')->firstOrFail();
    ($this->as)('produksi')->post("/manufacturing/work-orders/{$wo1->id}/submit")->assertRedirect();

    ($this->as)('produksi')->post("/manufacturing/boms/{$bom->id}/work-orders")->assertRedirect();
    $wo2 = WorkOrder::latest('id')->firstOrFail();
    ($this->as)('produksi')->post("/manufacturing/work-orders/{$wo2->id}/submit")->assertRedirect();

    expect($wo1->source_id)->toBe($bom->id)
        ->and($wo2->source_id)->toBe($bom->id);

    ($this->as)('manajer')->post("/manufacturing/boms/{$bom->id}/cancel")->assertInertiaFlash('toast.kind', 'error');
});

it('menolak BoM draf atau dibatalkan, dan memakai BoM final terbaru untuk WO baru', function () {
    $draftBom = ($this->makeBom)();
    ($this->as)('produksi')->post('/manufacturing/work-orders', [
        'item_id' => $this->product->id,
        'bom_id' => $draftBom->id,
        'posting_date' => '2026-11-20',
        'qty' => 10,
    ])->assertInertiaFlash('toast.kind', 'error');

    $bom1 = ($this->submitBom)($draftBom);
    ($this->as)('produksi')->post('/manufacturing/work-orders', [
        'item_id' => $this->product->id,
        'posting_date' => '2026-11-20',
        'qty' => 10,
    ])->assertRedirect();
    $wo1 = WorkOrder::latest('id')->firstOrFail();
    expect($wo1->source_id)->toBe($bom1->id);

    $this->travel(1)->minutes();
    $bom2 = ($this->submitBom)(($this->makeBom)([['item_id' => $this->raw->id, 'qty' => '3']]));

    ($this->as)('produksi')->post('/manufacturing/work-orders', [
        'item_id' => $this->product->id,
        'posting_date' => '2026-11-21',
        'qty' => 10,
    ])->assertRedirect();
    $wo2 = WorkOrder::latest('id')->firstOrFail();

    expect($wo1->fresh()->source_id)->toBe($bom1->id)
        ->and($wo2->source_id)->toBe($bom2->id);
});

it('mengunci dan menolak finalisasi WO draf kalau BoM sumbernya sudah dibatalkan', function () {
    $bom = ($this->submitBom)(($this->makeBom)());
    ($this->as)('produksi')->post("/manufacturing/boms/{$bom->id}/work-orders")->assertRedirect();
    $wo = WorkOrder::latest('id')->firstOrFail();

    ($this->as)('manajer')->post("/manufacturing/boms/{$bom->id}/cancel")->assertRedirect();

    ($this->as)('produksi')->get("/manufacturing/work-orders/{$wo->id}")->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('actions', fn ($actions) => collect($actions)->contains(fn ($action) => $action['key'] === 'submit' && str_contains((string) $action['blockedReason'], 'Dibatalkan'))));

    ($this->as)('produksi')->post("/manufacturing/work-orders/{$wo->id}/submit")->assertInertiaFlash('toast.kind', 'error');
});

it('menjalankan WO -> Hasil Produksi (karantina, jurnal 1302/1301) -> QC Lolos/Gagal/Batal', function () {
    $bom = ($this->submitBom)(($this->makeBom)([['item_id' => $this->raw->id, 'qty' => '1']]));
    ($this->as)('produksi')->post("/manufacturing/boms/{$bom->id}/work-orders")->assertRedirect();
    $wo = WorkOrder::latest('id')->firstOrFail();
    ($this->as)('produksi')->post("/manufacturing/work-orders/{$wo->id}/submit")->assertRedirect();

    ($this->as)('produksi')->post("/manufacturing/work-orders/{$wo->id}/production-entries")->assertRedirect();
    $pe = ProductionEntry::latest('id')->firstOrFail();

    // Hasil Produksi kedua dari WO yang sama ditolak.
    ($this->as)('produksi')->post("/manufacturing/work-orders/{$wo->id}/production-entries")->assertInertiaFlash('toast.kind', 'error');

    ($this->as)('produksi')->post("/manufacturing/production-entries/{$pe->id}/submit")->assertRedirect();
    $pe->refresh();
    $batch = Batch::findOrFail($pe->batch_id);

    expect($batch->status)->toBe(BatchStatus::Quarantine)
        ->and((float) $pe->total_cost)->toBeGreaterThan(0.0);

    $journal = GlEntry::where('voucher_number', $pe->number)->with('account')->get()->keyBy('account.code');
    expect($journal['1302']->debit)->toBe($pe->total_cost)
        ->and($journal['1301']->credit)->toBe($pe->total_cost);

    // Nilai saldo bets barang jadi = total biaya bahan.
    $fgBalance = StockBalance::where('batch_id', $batch->id)->firstOrFail();
    expect($fgBalance->value)->toBe($pe->total_cost);

    // QC Lolos -> bets Tersedia.
    ($this->as)('qc')->post("/manufacturing/production-entries/{$pe->id}/quality-checks")->assertRedirect();
    $qc = QualityCheck::latest('id')->firstOrFail();
    ($this->as)('qc')->post("/manufacturing/quality-checks/{$qc->id}/submit")->assertRedirect();
    expect($batch->fresh()->status)->toBe(BatchStatus::Available);

    // Batal QC -> kembali Karantina.
    ($this->as)('manajer')->post("/manufacturing/quality-checks/{$qc->id}/cancel")->assertRedirect();
    expect($batch->fresh()->status)->toBe(BatchStatus::Quarantine);

    // Amend QC jadi Gagal -> bets Ditolak.
    ($this->as)('qc')->post("/manufacturing/quality-checks/{$qc->id}/amend")->assertRedirect();
    $qc2 = QualityCheck::where('amended_from_id', $qc->id)->sole();
    ($this->as)('qc')->put("/manufacturing/quality-checks/{$qc2->id}", [
        'posting_date' => '2026-11-22',
        'result' => QualityCheck::FAILED,
    ])->assertRedirect();
    ($this->as)('qc')->post("/manufacturing/quality-checks/{$qc2->id}/submit")->assertRedirect();
    expect($batch->fresh()->status)->toBe(BatchStatus::Rejected);
});

it('menolak Hasil Produksi kalau bahan baku tidak cukup', function () {
    $bom = ($this->submitBom)(($this->makeBom)([['item_id' => $this->raw->id, 'qty' => '999999']]));
    ($this->as)('produksi')->post("/manufacturing/boms/{$bom->id}/work-orders")->assertRedirect();
    $wo = WorkOrder::latest('id')->firstOrFail();
    ($this->as)('produksi')->post("/manufacturing/work-orders/{$wo->id}/submit")->assertRedirect();
    ($this->as)('produksi')->post("/manufacturing/work-orders/{$wo->id}/production-entries")->assertRedirect();
    $pe = ProductionEntry::latest('id')->firstOrFail();

    ($this->as)('produksi')->post("/manufacturing/production-entries/{$pe->id}/submit")->assertInertiaFlash('toast.kind', 'error');
    expect($pe->fresh()->batch_id)->toBeNull();
});
