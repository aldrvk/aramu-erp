<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Inventory\Actions\CreateStockAdjustment;
use App\Modules\Inventory\Actions\SubmitStockAdjustment;
use App\Modules\Inventory\Enums\ItemType;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\Item;
use App\Modules\Manufacturing\Actions\CreateBom;
use App\Modules\Manufacturing\Actions\MakeProductionEntryFromWorkOrder;
use App\Modules\Manufacturing\Actions\MakeQualityCheckFromProductionEntry;
use App\Modules\Manufacturing\Actions\MakeWorkOrderFromBom;
use App\Modules\Manufacturing\Actions\SubmitBom;
use App\Modules\Manufacturing\Actions\SubmitProductionEntry;
use App\Modules\Manufacturing\Actions\SubmitQualityCheck;
use App\Modules\Manufacturing\Actions\SubmitWorkOrder;
use App\Modules\Manufacturing\Actions\UpdateProductionEntry;
use App\Modules\Manufacturing\Actions\UpdateQualityCheck;
use App\Modules\Manufacturing\Models\QualityCheck;
use Illuminate\Database\Seeder;

/**
 * Melengkapi data demo untuk modul Produksi, QC, dan Penyesuaian Stok lewat Action nyata,
 * sehingga seluruh 13 halaman dokumen langsung berisi data realistis setelah migrate:fresh --seed.
 */
class DemoScenarioSeeder extends Seeder
{
    public function run(
        CreateBom $createBom,
        SubmitBom $submitBom,
        MakeWorkOrderFromBom $makeWo,
        SubmitWorkOrder $submitWo,
        MakeProductionEntryFromWorkOrder $makePe,
        UpdateProductionEntry $updatePe,
        SubmitProductionEntry $submitPe,
        MakeQualityCheckFromProductionEntry $makeQc,
        UpdateQualityCheck $updateQc,
        SubmitQualityCheck $submitQc,
        CreateStockAdjustment $createAdj,
        SubmitStockAdjustment $submitAdj,
    ): void {
        $manager = User::where('email', 'demo.manajer@aramu.test')->firstOrFail();
        $produksi = User::where('email', 'demo.produksi@aramu.test')->firstOrFail();
        $qc = User::where('email', 'demo.qc@aramu.test')->firstOrFail();
        $gudang = User::where('email', 'demo.gudang@aramu.test')->firstOrFail();

        $products = Item::where('item_type', ItemType::FinishedGood->value)->orderBy('code')->take(2)->get();
        $jahe = Item::where('code', 'RM-JAHE')->firstOrFail();
        $serai = Item::where('code', 'RM-SERAI')->firstOrFail();
        $sachet = Item::where('code', 'PK-SACH')->firstOrFail();

        // Siklus lengkap: BoM -> WO -> PE -> QC Lolos (bets siap jual).
        $bom = $createBom->handle([
            'item_id' => $products[0]->id,
            'output_qty' => '50',
            'posting_date' => '2026-11-10',
            'notes' => 'Resep standar demo batch pertama.',
            'lines' => [
                ['item_id' => $jahe->id, 'qty' => '2'],
                ['item_id' => $serai->id, 'qty' => '1'],
                ['item_id' => $sachet->id, 'qty' => '50'],
            ],
        ], $produksi);
        $submitBom->handle($bom, $manager);

        $wo = $makeWo->handle($bom, $produksi);
        $submitWo->handle($wo, $produksi);

        $pe = $makePe->handle($wo, $produksi);
        $updatePe->handle($pe, [
            'posting_date' => '2026-11-12',
            'batch_code' => 'DEMO-PRD-001',
            'notes' => 'Hasil produksi batch demo pertama.',
        ]);
        $submitPe->handle($pe, $produksi);

        $qcDoc = $makeQc->handle($pe, $qc);
        $updateQc->handle($qcDoc, [
            'posting_date' => '2026-11-13',
            'result' => QualityCheck::PASSED,
            'notes' => 'Aroma, warna, dan segel lulus uji mutu.',
        ]);
        $submitQc->handle($qcDoc, $qc);

        // Siklus kedua berhenti di Hasil Produksi final (bets masih Karantina QC).
        $wo2 = $makeWo->handle($bom, $produksi);
        $submitWo->handle($wo2, $produksi);
        $pe2 = $makePe->handle($wo2, $produksi);
        $updatePe->handle($pe2, [
            'posting_date' => '2026-11-18',
            'batch_code' => 'DEMO-PRD-002',
            'notes' => 'Menunggu pemeriksaan QC.',
        ]);
        $submitPe->handle($pe2, $produksi);

        // Satu BoM draf menunggu persetujuan Manajer.
        if (isset($products[1])) {
            $createBom->handle([
                'item_id' => $products[1]->id,
                'output_qty' => '30',
                'posting_date' => '2026-11-22',
                'notes' => 'Menunggu persetujuan resep baru.',
                'lines' => [
                    ['item_id' => $jahe->id, 'qty' => '1.5'],
                    ['item_id' => $sachet->id, 'qty' => '30'],
                ],
            ], $produksi);
        }

        // Penyesuaian stok: satu final (kurang), satu draf menunggu Manajer.
        $jaheBatch = Batch::where('item_id', $jahe->id)->orderBy('id')->first();
        if ($jaheBatch) {
            $adj = $createAdj->handle([
                'posting_date' => '2026-11-19',
                'reason' => 'Selisih stock opname bahan rusak.',
                'lines' => [[
                    'item_id' => $jahe->id,
                    'warehouse_id' => $jahe->default_warehouse_id,
                    'batch_id' => $jaheBatch->id,
                    'direction' => 'out',
                    'qty' => '0.5',
                    'rate' => '0',
                ]],
            ], $gudang);
            $submitAdj->handle($adj, $manager);

            $createAdj->handle([
                'posting_date' => '2026-11-23',
                'reason' => 'Koreksi temuan hitung ulang menunggu persetujuan Manajer.',
                'lines' => [[
                    'item_id' => $jahe->id,
                    'warehouse_id' => $jahe->default_warehouse_id,
                    'batch_id' => $jaheBatch->id,
                    'direction' => 'in',
                    'qty' => '1',
                    'rate' => '28000',
                ]],
            ], $gudang);
        }
    }
}
