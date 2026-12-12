<?php

namespace App\Http\Controllers;

use App\Modules\Inventory\Enums\ItemType;
use App\Modules\Inventory\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class MasterDataController extends Controller
{
    public function items(Request $request): Response
    {
        $this->requirePermission('master_data.view');

        $products = Item::with('uom')
            ->where('item_type', ItemType::FinishedGood->value)
            ->orderBy('code')
            ->get()
            ->map(function (Item $item) {
                $lineName = $item->product_line ?? 'Lainnya';
                $months = $item->shelf_life_months;
                $shelfLife = match (true) {
                    $months === null => '-',
                    $months % 12 === 0 => ($months / 12).' tahun',
                    default => "{$months} bulan",
                };

                return [
                    'code' => $item->code,
                    'name' => $item->name,
                    'line' => $lineName,
                    'lineKey' => Str::slug($lineName),
                    'pack' => $item->uom->name ?? $item->uom->code,
                    'shelfLife' => $shelfLife,
                ];
            });

        $lines = $products
            ->groupBy('lineKey')
            ->map(fn ($group, $key) => [
                'key' => (string) $key,
                'name' => $group->first()['line'],
                'count' => $group->count(),
            ])
            ->values();

        return Inertia::render('master/Items', [
            'lines' => $lines,
            'products' => $products->values(),
        ]);
    }
}
