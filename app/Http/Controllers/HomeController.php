<?php

namespace App\Http\Controllers;

use App\Kernel\Document\Document;
use App\Kernel\Document\DocumentPage;
use App\Kernel\Enums\DocStatus;
use App\Kernel\PermissionMatrix;
use App\Kernel\StockLedger\StockBalance;
use App\Models\User;
use App\Modules\Inventory\Enums\BatchStatus;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Sales\Models\SalesInvoice;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $role = $user->getRoleNames()->first();
        $permissions = $user->getAllPermissions()->pluck('name')->all();
        $can = fn (string $p) => in_array($p, $permissions, true);

        [$tasks, $waiting] = $this->tasks($can);
        $access = $this->access($can);

        return Inertia::render('Home', [
            'intro' => $role ? __("roles.{$role}.intro") : 'Ringkasan dokumen dan tindakan yang menunggu Anda.',
            'tiles' => $this->tiles($can, count($tasks)),
            'tasks' => $tasks,
            'noTaskText' => 'Tidak ada dokumen yang menunggu tindakan Anda saat ini.',
            'waiting' => $waiting,
            'access' => $access,
        ]);
    }

    /**
     * @param  \Closure(string): bool  $can
     * @return array{0: list<array<string, string>>, 1: list<array<string, string>>}
     */
    private function tasks(\Closure $can): array
    {
        $tasks = [];
        $waiting = [];

        foreach (config('aramu_permissions.documents') as $type => $meta) {
            if (! $can("{$type}.view")) {
                continue;
            }

            $class = Relation::getMorphedModel($type);
            if (! $class || ! is_a($class, Document::class, true)) {
                continue;
            }

            $drafts = $class::query()->where('status', DocStatus::Draft)->orderByDesc('id')->limit(20)->get();
            foreach ($drafts as $doc) {
                $row = [
                    'no' => $doc->number,
                    'href' => DocumentPage::href($doc),
                    'label' => $meta['label'],
                    'party' => $this->partyOf($doc),
                    'what' => $can("{$type}.submit")
                        ? ($can("{$type}.create") ? 'Lengkapi lalu finalkan' : 'Periksa lalu setujui (finalkan)')
                        : 'Menunggu persetujuan '.PermissionMatrix::roleNames("{$type}.submit"),
                ];

                if ($can("{$type}.submit")) {
                    $tasks[] = $row;
                } elseif ($can("{$type}.create")) {
                    $waiting[] = $row;
                }
            }
        }

        return [$tasks, $waiting];
    }

    /**
     * @param  \Closure(string): bool  $can
     * @return list<array<string, mixed>>
     */
    private function tiles(\Closure $can, int $taskCount): array
    {
        $tiles = [
            ['label' => 'Perlu tindakan Anda', 'kind' => 'count', 'value' => $taskCount],
        ];

        if ($can('stock_report.view')) {
            $stockValue = StockBalance::where('qty', '>', 0)->sum('value');
            $quarantine = StockBalance::where('qty', '>', 0)
                ->whereHas('batch', fn ($q) => $q->where('status', BatchStatus::Quarantine))
                ->count();
            $tiles[] = ['label' => 'Nilai persediaan', 'kind' => 'money', 'value' => (float) $stockValue];
            $tiles[] = ['label' => 'Bets karantina QC', 'kind' => 'count', 'value' => $quarantine];
        }

        if ($can('ledger_report.view')) {
            $receivable = SalesInvoice::where('status', DocStatus::Submitted)->get()
                ->reduce(fn (string $sum, SalesInvoice $inv) => bcadd($sum, $inv->outstanding(), 2), '0');
            $payable = PurchaseInvoice::where('status', DocStatus::Submitted)->get()
                ->reduce(fn (string $sum, PurchaseInvoice $inv) => bcadd($sum, $inv->outstanding(), 2), '0');
            $tiles[] = ['label' => 'Sisa piutang', 'kind' => 'money', 'value' => (float) $receivable];
            if (count($tiles) < 4) {
                $tiles[] = ['label' => 'Sisa hutang', 'kind' => 'money', 'value' => (float) $payable];
            }
        }

        if (count($tiles) < 2) {
            $tiles[] = ['label' => 'Akun aktif', 'kind' => 'count', 'value' => User::where('is_active', true)->count()];
        }

        return array_slice($tiles, 0, 4);
    }

    /**
     * @param  \Closure(string): bool  $can
     * @return list<array{label: string, create: bool, submit: bool, cancel: bool}>
     */
    private function access(\Closure $can): array
    {
        $rows = [];
        foreach (config('aramu_permissions.documents') as $type => $meta) {
            if (! $can("{$type}.view")) {
                continue;
            }
            $rows[] = [
                'label' => $meta['label'],
                'create' => $can("{$type}.create"),
                'submit' => $can("{$type}.submit"),
                'cancel' => $can("{$type}.cancel"),
            ];
        }

        return $rows;
    }

    private function partyOf(Document $doc): string
    {
        foreach (['supplier', 'customer', 'item'] as $rel) {
            if (method_exists($doc, $rel)) {
                $related = $doc->getRelationValue($rel);
                if ($related && isset($related->name)) {
                    return (string) $related->name;
                }
            }
        }

        return 'Gudang';
    }
}
