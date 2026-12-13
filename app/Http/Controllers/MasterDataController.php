<?php

namespace App\Http\Controllers;

use App\Modules\Inventory\Enums\ItemType;
use App\Modules\Inventory\Models\Item;
use App\Modules\Inventory\Models\Uom;
use App\Modules\Inventory\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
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
                    'id' => $item->id,
                    'code' => $item->code,
                    'name' => $item->name,
                    'line' => $lineName,
                    'lineKey' => Str::slug($lineName),
                    'pack' => $item->uom->name ?? $item->uom->code,
                    'shelfLife' => $shelfLife,
                    'active' => (bool) $item->is_active,
                    'selling_price' => $item->selling_price,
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
            'canManage' => $request->user()->can('master_data.manage'),
            'uoms' => Uom::orderBy('code')->get(['id', 'code', 'name']),
            'warehouses' => Warehouse::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function storeItem(Request $request): RedirectResponse
    {
        $this->requirePermission('master_data.manage');

        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', Rule::unique('items', 'code')],
            'name' => ['required', 'string', 'max:150'],
            'item_type' => ['required', Rule::in([ItemType::RawMaterial->value, ItemType::Packaging->value, ItemType::FinishedGood->value])],
            'uom_id' => ['required', 'integer', Rule::exists('uoms', 'id')],
            'default_warehouse_id' => ['required', 'integer', Rule::exists('warehouses', 'id')],
            'product_line' => ['nullable', 'string', 'max:60'],
            'shelf_life_months' => ['nullable', 'integer', 'min:1', 'max:120'],
            'selling_price' => ['nullable', 'numeric', 'gte:0'],
        ]);

        $item = Item::create($data + ['is_active' => true]);

        Inertia::flash('toast', ['kind' => 'success', 'message' => "Item {$item->code} berhasil ditambahkan."]);

        return to_route('items');
    }

    public function updateItem(Request $request, Item $item): RedirectResponse
    {
        $this->requirePermission('master_data.manage');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'selling_price' => ['nullable', 'numeric', 'gte:0'],
            'is_active' => ['required', 'boolean'],
        ]);

        $item->update($data);

        Inertia::flash('toast', ['kind' => 'success', 'message' => "Item {$item->code} diperbarui."]);

        return to_route('items');
    }
}
