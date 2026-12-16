<?php

namespace App\Http\Controllers;

use App\Modules\Accounting\Enums\AccountType;
use App\Modules\Accounting\Models\Account;
use App\Modules\Inventory\Enums\ItemType;
use App\Modules\Inventory\Models\Item;
use App\Modules\Inventory\Models\Uom;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Purchasing\Models\Supplier;
use App\Modules\Sales\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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
                    'min_stock' => $item->min_stock ?? '0',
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
            'warehouses' => Warehouse::orderBy('name')->get(['id', 'code', 'name', 'is_active']),
            'suppliers' => Supplier::orderBy('code')->get(['id', 'code', 'name', 'phone', 'is_active']),
            'customers' => Customer::orderBy('code')->get(['id', 'code', 'name', 'phone', 'is_active']),
            'accounts' => Account::orderBy('code')->get(['id', 'code', 'name', 'account_type', 'is_active']),
            'conversions' => Schema::hasTable('uom_conversions')
                ? DB::table('uom_conversions as c')
                    ->join('uoms as f', 'f.id', '=', 'c.from_uom_id')
                    ->join('uoms as t', 't.id', '=', 'c.to_uom_id')
                    ->orderBy('f.code')
                    ->get(['c.id', 'f.code as from_code', 't.code as to_code', 'c.factor'])
                : [],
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

        return $this->ok("Item {$item->code} berhasil ditambahkan.");
    }

    public function updateItem(Request $request, Item $item): RedirectResponse
    {
        $this->requirePermission('master_data.manage');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'selling_price' => ['nullable', 'numeric', 'gte:0'],
            'min_stock' => ['nullable', 'numeric', 'gte:0'],
            'is_active' => ['required', 'boolean'],
        ]);

        $item->update($data);

        return $this->ok("Item {$item->code} diperbarui.");
    }

    public function storeConversion(Request $request): RedirectResponse
    {
        $this->requirePermission('master_data.manage');

        $data = $request->validate([
            'from_uom_id' => ['required', 'integer', Rule::exists('uoms', 'id')],
            'to_uom_id' => ['required', 'integer', 'different:from_uom_id', Rule::exists('uoms', 'id')],
            'factor' => ['required', 'numeric', 'gt:0'],
        ]);

        DB::table('uom_conversions')->updateOrInsert(
            ['from_uom_id' => $data['from_uom_id'], 'to_uom_id' => $data['to_uom_id']],
            ['factor' => bcadd((string) $data['factor'], '0', 4), 'updated_at' => now(), 'created_at' => now()],
        );

        return $this->ok('Konversi satuan disimpan.');
    }

    public function storeSupplier(Request $request): RedirectResponse
    {
        $this->requirePermission('master_data.manage');

        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', Rule::unique('suppliers', 'code')],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);

        $supplier = Supplier::create($data + ['is_active' => true]);

        return $this->ok("Pemasok {$supplier->name} berhasil ditambahkan.");
    }

    public function updateSupplier(Request $request, Supplier $supplier): RedirectResponse
    {
        $this->requirePermission('master_data.manage');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'is_active' => ['required', 'boolean'],
        ]);

        $supplier->update($data);

        return $this->ok("Pemasok {$supplier->name} diperbarui.");
    }

    public function storeCustomer(Request $request): RedirectResponse
    {
        $this->requirePermission('master_data.manage');

        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', Rule::unique('customers', 'code')],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);

        $customer = Customer::create($data + ['is_active' => true]);

        return $this->ok("Pelanggan {$customer->name} berhasil ditambahkan.");
    }

    public function updateCustomer(Request $request, Customer $customer): RedirectResponse
    {
        $this->requirePermission('master_data.manage');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'is_active' => ['required', 'boolean'],
        ]);

        $customer->update($data);

        return $this->ok("Pelanggan {$customer->name} diperbarui.");
    }

    public function storeWarehouse(Request $request): RedirectResponse
    {
        $this->requirePermission('master_data.manage');

        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', Rule::unique('warehouses', 'code')],
            'name' => ['required', 'string', 'max:150'],
        ]);

        $warehouse = Warehouse::create($data + ['is_active' => true]);

        return $this->ok("Gudang {$warehouse->name} berhasil ditambahkan.");
    }

    public function updateWarehouse(Request $request, Warehouse $warehouse): RedirectResponse
    {
        $this->requirePermission('master_data.manage');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'is_active' => ['required', 'boolean'],
        ]);

        $warehouse->update($data);

        return $this->ok("Gudang {$warehouse->name} diperbarui.");
    }

    public function storeAccount(Request $request): RedirectResponse
    {
        $this->requirePermission('master_data.manage');

        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('accounts', 'code')],
            'name' => ['required', 'string', 'max:150'],
            'account_type' => ['required', Rule::in(array_map(fn (AccountType $t) => $t->value, AccountType::cases()))],
        ]);

        $account = Account::create($data + ['is_active' => true]);

        return $this->ok("Akun {$account->code} berhasil ditambahkan.");
    }

    public function updateAccount(Request $request, Account $account): RedirectResponse
    {
        $this->requirePermission('master_data.manage');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'is_active' => ['required', 'boolean'],
        ]);

        $account->update($data);

        return $this->ok("Akun {$account->code} diperbarui.");
    }

    private function ok(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['kind' => 'success', 'message' => $message]);

        return to_route('items');
    }
}
