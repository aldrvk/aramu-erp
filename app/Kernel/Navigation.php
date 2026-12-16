<?php

namespace App\Kernel;

use App\Kernel\Enums\DocStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Menyusun menu sidebar per izin user dengan hitungan draf langsung dari tabel dokumen.
 */
final class Navigation
{
    public const MENU = [
        'Pembelian' => ['purchase_order', 'goods_receipt', 'purchase_invoice', 'supplier_payment'],
        'Produksi' => ['bom', 'work_order', 'production_entry', 'quality_check'],
        'Penjualan' => ['sales_order', 'delivery_note', 'sales_invoice'],
        'Gudang' => ['@stock_report', 'stock_adjustment'],
        'Keuangan' => ['customer_payment', '@ledger_report'],
        'Data Master' => ['@master_data'],
        'Sistem' => ['@users', '@audit_log'],
        'Tambahan' => ['@mrp', '@batch_trace', '@returns'],
    ];

    private const PAGE_ROUTES = [
        'stock_report' => 'stock',
        'ledger_report' => 'ledger',
        'master_data' => 'items',
        'users' => 'access',
        'audit_log' => 'audit_log',
        'mrp' => 'mrp',
        'batch_trace' => 'batch_trace',
        'returns' => 'returns.index',
    ];

    private const EXTRA_PAGES = [
        'audit_log' => ['label' => 'Audit Log', 'permission' => 'users.view'],
        'mrp' => ['label' => 'MRP Sederhana', 'permission' => 'stock_report.view'],
        'batch_trace' => ['label' => 'Penelusuran Bets', 'permission' => 'stock_report.view'],
        'returns' => ['label' => 'Retur Barang', 'permission' => 'sales_invoice.view'],
    ];

    /** @return list<array{title: string, items: list<array<string, mixed>>}> */
    public static function forUser(User $user): array
    {
        $permissions = $user->getAllPermissions()->pluck('name')->all();
        $can = fn (string $permission) => in_array($permission, $permissions, true);
        $groups = [];

        foreach (self::MENU as $title => $keys) {
            $items = [];

            foreach ($keys as $key) {
                if (str_starts_with($key, '@')) {
                    $page = substr($key, 1);
                    $extra = self::EXTRA_PAGES[$page] ?? null;
                    $permission = $extra ? $extra['permission'] : "{$page}.view";
                    $label = $extra ? $extra['label'] : config("aramu_permissions.pages.{$page}.label");

                    if ($can($permission)) {
                        $items[] = [
                            'key' => $page,
                            'label' => $label,
                            'href' => route(self::PAGE_ROUTES[$page], [], false),
                            'badge' => null,
                        ];
                    }

                    continue;
                }

                if ($can("{$key}.view")) {
                    $model = Relation::getMorphedModel($key);
                    $waiting = ($can("{$key}.submit") && $model)
                        ? $model::where('status', DocStatus::Draft)->count()
                        : 0;

                    $items[] = [
                        'key' => $key,
                        'label' => config("aramu_permissions.documents.{$key}.label"),
                        'href' => route("{$key}.index", [], false),
                        'badge' => $waiting ?: null,
                    ];
                }
            }

            if ($items) {
                $groups[] = ['title' => $title, 'items' => $items];
            }
        }

        return $groups;
    }
}
