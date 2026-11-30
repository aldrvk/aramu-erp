<?php

namespace App\Prototype;

use App\Kernel\Enums\DocStatus;
use App\Kernel\PermissionMatrix;

/**
 * Menyusun props Inertia per halaman dari Simulation. Angka dikirim mentah (rupiah dan qty bulat),
 * tanggal dalam format Y-m-d; React yang memformat lewat resources/js/lib/format.ts.
 * Akses diputuskan di sini dari daftar izin, sama seperti nanti Policy memakai $user->can().
 */
class Screens
{
    private const MENU = [
        'Pembelian' => ['purchase_order', 'goods_receipt', 'purchase_invoice', 'supplier_payment'],
        'Produksi' => ['bom', 'work_order', 'production_entry', 'quality_check'],
        'Penjualan' => ['sales_order', 'delivery_note', 'sales_invoice'],
        'Gudang' => ['@stock_report', 'stock_adjustment'],
        'Keuangan' => ['customer_payment', '@ledger_report'],
        'Data Master' => ['@master_data'],
        'Sistem' => ['@users'],
    ];

    private const PAGE_ROUTES = [
        'stock_report' => 'stock',
        'ledger_report' => 'ledger',
        'master_data' => 'items',
        'users' => 'access',
    ];

    /** @param list<string> $permissions */
    public function __construct(private Simulation $sim, private array $permissions) {}

    public static function roleProfile(string $role): array
    {
        return [
            'key' => $role,
            'user' => "demo.{$role}",
            'label' => config("aramu_permissions.roles.{$role}"),
        ] + SimulationData::ROLES[$role];
    }

    public static function roleCards(): array
    {
        return array_map(function (string $role) {
            $visible = (new self(new Simulation, PermissionMatrix::for($role)))->navigation();

            return self::roleProfile($role) + [
                'menuCount' => array_sum(array_map(fn ($g) => count($g['items']), $visible)),
            ];
        }, array_keys(config('aramu_permissions.roles')));
    }

    public function navigation(): array
    {
        $groups = [];

        foreach (self::MENU as $title => $keys) {
            $items = [];

            foreach ($keys as $key) {
                if (str_starts_with($key, '@')) {
                    $page = substr($key, 1);
                    if ($this->can("{$page}.view")) {
                        $items[] = ['label' => config("aramu_permissions.pages.{$page}.label"), 'href' => route(self::PAGE_ROUTES[$page], [], false), 'badge' => null];
                    }

                    continue;
                }

                if ($this->can("{$key}.view")) {
                    $waiting = $this->can("{$key}.submit")
                        ? count(array_filter($this->sim->ofType($key), fn ($d) => $d['status'] === 'draft'))
                        : 0;
                    $items[] = ['label' => $this->type($key)['label'], 'href' => route('documents.index', $key, false), 'badge' => $waiting ?: null];
                }
            }

            if ($items) {
                $groups[] = ['title' => $title, 'items' => $items];
            }
        }

        return $groups;
    }

    public function home(string $role): array
    {
        $docs = $this->sim->documents();
        $tasks = [];
        $waiting = [];
        $row = fn (array $d, string $what) => [
            'no' => $d['no'],
            'href' => $this->docHref($d),
            'label' => $this->type($d['type'])['label'],
            'party' => $this->partyOf($d),
            'what' => $what,
        ];

        foreach ($docs as $d) {
            $t = $d['type'];
            $next = $this->type($t)['next'];

            if ($d['status'] === 'draft' && $this->can("{$t}.submit")) {
                $tasks[] = $row($d, $this->can("{$t}.create") ? 'Lengkapi lalu finalkan' : 'Periksa lalu setujui (finalkan)');
            } elseif ($d['status'] === 'draft' && $this->can("{$t}.create")) {
                $waiting[] = $row($d, 'Menunggu persetujuan '.$this->roleNames($this->type($t)['submit']));
            }

            if ($d['status'] === 'submitted' && $next && $this->can("{$next}.create") && ! $this->sim->hasActiveChild($d)) {
                $tasks[] = $row($d, 'Buat '.$this->type($next)['label'].' dari dokumen ini');
            }
        }

        $balances = $this->sim->accountBalances();
        $nearExpiry = count(array_filter($this->sim->balances(), fn ($b) => $b['qty'] > 0 && $b['expiry'] && Simulation::daysUntil($b['expiry']) <= 60));
        $unshippedSo = count(array_filter($this->sim->ofType('sales_order'), fn ($d) => $d['status'] === 'submitted' && ! $this->sim->hasActiveChild($d)));

        $tiles = [
            ['label' => 'Penjualan November (DPP)', 'kind' => 'money', 'value' => -($balances['4101'] ?? 0), 'note' => 'dari faktur yang sudah final', 'needs' => ['sales_invoice.view']],
            ['label' => 'Piutang terbuka', 'kind' => 'money', 'value' => $balances['1201'] ?? 0, 'note' => 'saldo akun 1201', 'needs' => ['sales_invoice.view']],
            ['label' => 'Hutang usaha', 'kind' => 'money', 'value' => -($balances['2101'] ?? 0), 'note' => 'saldo akun 2101', 'needs' => ['purchase_invoice.view']],
            ['label' => 'Bets karantina QC', 'kind' => 'count', 'value' => count($this->sim->quarantined()), 'note' => 'menunggu pemeriksaan mutu', 'needs' => ['quality_check.view']],
            ['label' => 'Bets kedaluwarsa dalam 60 hari', 'kind' => 'count', 'value' => $nearExpiry, 'note' => 'perlu dipakai lebih dulu', 'needs' => ['stock_report.view']],
            ['label' => 'PO menunggu persetujuan', 'kind' => 'count', 'value' => count(array_filter($this->sim->ofType('purchase_order'), fn ($d) => $d['status'] === 'draft')), 'note' => 'status draf', 'needs' => ['purchase_order.create', 'purchase_order.submit']],
            ['label' => 'Sales Order belum dikirim', 'kind' => 'count', 'value' => $unshippedSo, 'note' => 'belum ada surat jalan', 'needs' => ['sales_order.create', 'delivery_note.create', 'sales_order.cancel']],
            ['label' => 'Akun pengguna', 'kind' => 'count', 'value' => count(config('aramu_permissions.roles')), 'note' => 'satu akun demo per peran', 'needs' => ['users.manage']],
            ['label' => 'Peran', 'kind' => 'count', 'value' => count(config('aramu_permissions.roles')), 'note' => 'izin per aksi per dokumen', 'needs' => ['users.manage']],
            ['label' => 'Item produk', 'kind' => 'count', 'value' => $this->productCount(), 'note' => 'lima lini katalog ARAMU', 'needs' => ['users.manage']],
        ];
        $tiles = array_slice(array_values(array_filter($tiles, fn ($t) => array_filter($t['needs'], $this->can(...)))), 0, 4);

        $access = [];
        foreach ($this->types() as $key => $def) {
            if ($this->can("{$key}.view")) {
                $access[] = ['label' => $def['label'], 'create' => $this->can("{$key}.create"), 'submit' => $this->can("{$key}.submit"), 'cancel' => $this->can("{$key}.cancel")];
            }
        }

        return [
            'intro' => SimulationData::ROLES[$role]['intro'],
            'tiles' => array_map(fn ($t) => array_diff_key($t, ['needs' => 1]), $tiles),
            'tasks' => $tasks,
            'noTaskText' => $this->hasAnyTransactionRight()
                ? 'Tidak ada dokumen yang menunggu Anda saat ini.'
                : 'Peran ini tidak punya tugas transaksi. Kelola akun di menu Pengguna & Hak Akses.',
            'waiting' => $waiting,
            'access' => $access,
        ];
    }

    public function documentList(string $type): array
    {
        $def = $this->type($type);
        $docs = $this->sim->ofType($type);
        usort($docs, fn ($a, $b) => [$b['date'], $b['no']] <=> [$a['date'], $a['no']]);

        return [
            'docType' => $this->typeMeta($type),
            'createUrl' => $def['source'] ? null : route('documents.store', $type, false),
            'hint' => $def['source']
                ? 'Dokumen ini tidak diketik dari nol. Ia dibuat dari '.$this->type($def['source'])['label'].' yang sudah final lewat tombol "Buat '.$def['label'].'" di dokumen sumber.'
                : null,
            'documents' => array_map(fn ($d) => [
                'no' => $d['no'],
                'href' => $this->docHref($d),
                'party' => $this->partyOf($d),
                'date' => $d['date'],
                'sourceNo' => $d['source'] ?? null,
                'value' => $this->valueOf($d),
                'status' => $d['status'],
            ], $docs),
        ];
    }

    public function documentShow(array $doc): array
    {
        $type = $doc['type'];
        $def = $this->type($type);

        return [
            'docType' => $this->typeMeta($type),
            'document' => [
                'no' => $doc['no'],
                'status' => $doc['status'],
                'note' => $doc['note'] ?? null,
                'fields' => $this->fields($doc),
                'lines' => $this->lines($doc),
                'totals' => $this->totals($doc),
            ],
            'actions' => array_map(fn ($a) => $a + ['url' => route('documents.action', [$type, $doc['no'], $a['key']], false)], $this->actions($doc)),
            'flow' => $this->flow($doc),
            'impact' => $this->impact($doc),
            'audit' => array_values(array_filter([
                ['label' => 'Dibuat', 'date' => $doc['date'], 'user' => 'demo.'.$def['create'][0]],
                $doc['status'] !== 'draft' ? ['label' => 'Difinalkan', 'date' => null, 'user' => 'demo.'.$def['submit'][0]] : null,
                $doc['status'] === 'cancelled' ? ['label' => 'Dibatalkan', 'date' => null, 'user' => 'demo.'.$def['cancel'][0]] : null,
            ])),
        ];
    }

    /**
     * Aksi yang sah untuk status dokumen. Izin per aksi dikirim sebagai nama permission;
     * React mengunci tombol yang izinnya tidak dimiliki user, server menolak dengan 403.
     */
    public function actions(array $doc): array
    {
        $type = $doc['type'];
        $def = $this->type($type);
        $writes = $this->sim->journal($doc) || $this->sim->stockMoves($doc);
        $actions = [];

        foreach (DocStatus::from($doc['status'])->allowedActions() as $action) {
            $actions[] = match ($action) {
                'create' => $this->action('save', 'Simpan draf', 'default', "{$type}.create", null),
                'submit' => $this->action('submit', 'Finalkan', 'primary', "{$type}.submit", $writes ? 'Menulis jurnal dan stok' : 'Mengunci dokumen'),
                'next' => $def['next'] && ! $this->sim->hasActiveChild($doc)
                    ? $this->action('next', 'Buat '.$this->type($def['next'])['label'], 'primary', "{$def['next']}.create", 'Isi disalin otomatis')
                    : null,
                'cancel' => $this->action('cancel', 'Batalkan', 'danger', "{$type}.cancel", 'Menambah baris pembalik'),
                'amend' => $this->action('amend', 'Buat revisi (amend)', 'primary', "{$type}.create", 'Draf baru bernomor -1'),
            };
        }

        if (in_array($type, ['purchase_order', 'delivery_note', 'sales_invoice'], true) && $doc['status'] !== 'draft') {
            $actions[] = ['key' => 'print', 'label' => 'Cetak PDF', 'variant' => 'default', 'permission' => "{$type}.view", 'hint' => null, 'lockedHint' => null];
        }

        return array_values(array_filter($actions));
    }

    public function stock(): array
    {
        $quarantined = $this->sim->quarantined();
        $rows = array_values(array_filter($this->sim->balances(), fn ($b) => $b['qty'] > 0));
        usort($rows, fn ($a, $b) => [$a['item'], $a['expiry'] ?? '9999'] <=> [$b['item'], $b['expiry'] ?? '9999']);

        $rank = [];
        $value = ['raw' => 0, 'finished' => 0];
        $out = [];

        foreach ($rows as $b) {
            $item = SimulationData::ITEMS[$b['item']];
            $held = in_array($b['batch'], $quarantined, true);
            $days = $b['expiry'] ? Simulation::daysUntil($b['expiry']) : null;
            $group = empty($item['finished']) ? 'raw' : 'finished';
            $value[$group] += $b['qty'] * $item['cost'];

            $out[] = [
                'item' => $item['name'],
                'warehouse' => $item['warehouse'],
                'batch' => $b['batch'],
                'expiry' => $b['expiry'],
                'daysLeft' => $days,
                'qty' => $b['qty'],
                'unit' => $item['unit'],
                'value' => $b['qty'] * $item['cost'],
                'fefoRank' => $held ? null : ($rank[$b['item']] = ($rank[$b['item']] ?? 0) + 1),
                'state' => $held ? 'quarantine' : ($days !== null && $days <= 60 ? 'expiring' : 'available'),
                'group' => $group,
            ];
        }

        return [
            'tiles' => [
                ['label' => 'Nilai bahan dan kemasan', 'kind' => 'money', 'value' => $value['raw']],
                ['label' => 'Nilai barang jadi', 'kind' => 'money', 'value' => $value['finished']],
                ['label' => 'Bets aktif', 'kind' => 'count', 'value' => count($out)],
                ['label' => 'Bets karantina QC', 'kind' => 'count', 'value' => count($quarantined)],
            ],
            'batches' => $out,
        ];
    }

    public function ledger(): array
    {
        $g = $this->sim->accountBalances();
        $trial = [];

        foreach (SimulationData::ACCOUNTS as $code => $name) {
            $net = $g[$code] ?? 0;
            if ($net !== 0) {
                $trial[] = ['code' => $code, 'name' => $name, 'debit' => max($net, 0), 'credit' => max(-$net, 0)];
            }
        }

        $sumPrefix = fn (string $p) => array_sum(array_filter($g, fn ($k) => str_starts_with((string) $k, $p), ARRAY_FILTER_USE_KEY));
        $revenue = -($g['4101'] ?? 0);
        $cogs = $g['5101'] ?? 0;
        $shrink = $g['5201'] ?? 0;
        $profit = $revenue - $cogs - $shrink;
        $liabilities = -$sumPrefix('2');
        $equity = -$sumPrefix('3');

        return [
            'trialBalance' => $trial,
            'totals' => $this->debitCredit($trial),
            'profitLoss' => [
                ['label' => 'Penjualan (DPP)', 'amount' => $revenue, 'strong' => false],
                ['label' => 'Harga pokok penjualan', 'amount' => -$cogs, 'strong' => false],
                ['label' => 'Selisih persediaan', 'amount' => -$shrink, 'strong' => false],
                ['label' => 'Laba kotor', 'amount' => $profit, 'strong' => true],
            ],
            'balanceSheet' => [
                ['label' => 'Total aset', 'amount' => $sumPrefix('1'), 'strong' => true],
                ['label' => 'Kewajiban', 'amount' => $liabilities, 'strong' => false],
                ['label' => 'Modal', 'amount' => $equity, 'strong' => false],
                ['label' => 'Laba berjalan', 'amount' => $profit, 'strong' => false],
                ['label' => 'Kewajiban + modal + laba', 'amount' => $liabilities + $equity + $profit, 'strong' => true],
            ],
        ];
    }

    public function items(): array
    {
        $products = [];
        $lines = [];

        foreach (SimulationData::PRODUCT_LINES as $key => $line) {
            $lines[] = ['key' => $key, 'name' => $line['name'], 'count' => count($line['variants'])];

            foreach ($line['variants'] as $i => $variant) {
                $products[] = [
                    'code' => sprintf('FG-%s-%02d', $key, $i + 1),
                    'name' => $variant,
                    'line' => $line['name'],
                    'lineKey' => $key,
                    'pack' => $line['pack'],
                    'shelfLife' => $line['life'],
                ];
            }
        }

        return ['lines' => $lines, 'products' => $products];
    }

    public function access(): array
    {
        $roles = array_keys(config('aramu_permissions.roles'));
        $grants = PermissionMatrix::grants();
        $rows = [];

        foreach ($this->types() as $key => $def) {
            $rows[] = ['label' => $def['label'], 'cells' => array_map(fn ($r) => implode(' ', array_filter([
                in_array("{$key}.view", $grants[$r], true) ? 'L' : null,
                in_array("{$key}.create", $grants[$r], true) ? 'B' : null,
                in_array("{$key}.submit", $grants[$r], true) ? 'F' : null,
                in_array("{$key}.cancel", $grants[$r], true) ? 'C' : null,
            ])), $roles)];
        }

        foreach (config('aramu_permissions.pages') as $key => $def) {
            $rows[] = ['label' => $def['label'], 'cells' => array_map(fn ($r) => in_array("{$key}.view", $grants[$r], true) ? 'L' : '', $roles)];
        }

        return [
            'roles' => array_map(fn ($r) => ['key' => $r, 'short' => SimulationData::ROLES[$r]['short']], $roles),
            'matrix' => $rows,
            'users' => array_map(fn ($r) => self::roleProfile($r), $roles),
        ];
    }

    public function notice(array $doc, string $action): string
    {
        $type = $this->type($doc['type']);
        $gl = count($this->sim->journal($doc));
        $sl = count($this->sim->stockMoves($doc));

        return match ($action) {
            'save' => "Draf {$doc['no']} disimpan. Draf belum menulis apa pun ke buku besar atau stok.",
            'submit' => "{$doc['no']} akan difinalkan dan terkunci".($gl || $sl ? ", lalu menulis {$gl} baris jurnal dan {$sl} baris stok dalam satu transaksi database." : '.'),
            'next' => $this->type($type['next'])['label']." akan dibuat dari {$doc['no']} dengan isi baris disalin otomatis.",
            'cancel' => "{$doc['no']} akan dibatalkan. Data asli tetap ada, ledger mendapat baris pembalik.",
            'amend' => "Revisi {$doc['no']}-1 akan dibuat sebagai draf baru.",
            'print' => "{$doc['no']} akan dicetak sebagai PDF dengan kop perusahaan (DomPDF).",
        };
    }

    public function can(string $permission): bool
    {
        return in_array($permission, $this->permissions, true);
    }

    private function action(string $key, string $label, string $variant, string $permission, ?string $hint): array
    {
        [$type, $verb] = explode('.', $permission);

        return [
            'key' => $key,
            'label' => $label,
            'variant' => $variant,
            'permission' => $permission,
            'hint' => $hint,
            'lockedHint' => 'Butuh peran '.$this->roleNames($this->type($type)[$verb]),
        ];
    }

    private function fields(array $doc): array
    {
        $def = $this->type($doc['type']);
        $item = isset($doc['item']) ? SimulationData::ITEMS[$doc['item']] : null;
        $fields = [
            ['label' => 'Nomor', 'value' => $doc['no'], 'kind' => 'mono'],
            ['label' => 'Tanggal posting', 'value' => $doc['date'], 'kind' => 'date'],
            ['label' => $def['party'], 'value' => $this->partyOf($doc), 'kind' => 'strong'],
            ['label' => 'Dokumen sumber', 'value' => $doc['source'] ?? null, 'kind' => 'mono'],
        ];

        if (isset($doc['target'])) {
            $fields[] = ['label' => 'Jumlah produksi', 'value' => "{$doc['target']} {$item['unit']}", 'kind' => 'strong'];
        }
        if (isset($doc['per'])) {
            $fields[] = ['label' => 'Untuk produksi', 'value' => "{$doc['per']} {$item['unit']}", 'kind' => 'text'];
        }
        if (isset($doc['batch'])) {
            $fields[] = ['label' => 'Bets diperiksa', 'value' => $doc['batch'], 'kind' => 'mono'];
        }

        return $fields;
    }

    private function lines(array $doc): array
    {
        $type = $doc['type'];

        if (isset($doc['amount'])) {
            return ['kind' => 'payment', 'rows' => [['description' => 'Pelunasan '.($doc['source'] ?? ''), 'amount' => $doc['amount']]]];
        }

        if (isset($doc['checks'])) {
            return ['kind' => 'checks', 'rows' => $doc['checks']];
        }

        return [
            'kind' => 'items',
            'showBatch' => in_array($type, ['goods_receipt', 'production_entry', 'delivery_note', 'stock_adjustment'], true),
            'showDirection' => $type === 'production_entry',
            'priceLabel' => match ($type) {
                'purchase_order', 'sales_order', 'purchase_invoice', 'sales_invoice' => 'Harga',
                'goods_receipt' => 'Harga PO',
                default => 'Biaya rata-rata',
            },
            'rows' => array_map(fn ($l) => [
                'item' => SimulationData::ITEMS[$l['item']]['name'],
                'unit' => SimulationData::ITEMS[$l['item']]['unit'],
                'direction' => $l['direction'] > 0 ? 'in' : ($l['direction'] < 0 ? 'out' : null),
                'batch' => $l['batch'],
                'expiry' => $l['expiry'],
                'qty' => $l['qty'],
                'rate' => $l['rate'],
                'amount' => $l['qty'] * $l['rate'],
            ], $doc['lines']),
        ];
    }

    private function totals(array $doc): array
    {
        $v = $this->sim->subtotal($doc);
        $unit = isset($doc['item']) ? SimulationData::ITEMS[$doc['item']]['unit'] : '';

        return match ($doc['type']) {
            'purchase_order', 'sales_order', 'purchase_invoice', 'sales_invoice' => [
                ['label' => 'Subtotal (DPP)', 'amount' => $v, 'tone' => null],
                ['label' => 'PPN 12% x DPP nilai lain 11/12', 'amount' => Simulation::ppn($v), 'tone' => 'muted'],
                ['label' => 'Total', 'amount' => $v + Simulation::ppn($v), 'tone' => 'strong'],
            ],
            'goods_receipt', 'delivery_note', 'stock_adjustment' => [['label' => 'Nilai persediaan', 'amount' => $v, 'tone' => 'strong']],
            'production_entry' => [
                ['label' => 'Biaya bahan terpakai', 'amount' => $this->sim->consumed($doc), 'tone' => 'strong'],
                ['label' => "Biaya bahan per {$unit}", 'amount' => intdiv($this->sim->consumed($doc), $doc['target']), 'tone' => 'muted'],
            ],
            'bom' => [
                ['label' => "Biaya bahan per {$doc['per']} {$unit}", 'amount' => $v, 'tone' => 'strong'],
                ['label' => "Per {$unit}", 'amount' => intdiv($v, $doc['per']), 'tone' => 'muted'],
            ],
            'work_order' => [['label' => 'Perkiraan biaya bahan', 'amount' => $v, 'tone' => 'strong']],
            default => [],
        };
    }

    private function impact(array $doc): array
    {
        $journal = $this->sim->journal($doc);
        $moves = $this->sim->stockMoves($doc);
        $cancelled = $doc['status'] === 'cancelled';

        $gl = array_map(fn ($j) => ['account' => $j[0], 'name' => SimulationData::ACCOUNTS[$j[0]], 'debit' => $j[1], 'credit' => $j[2], 'reversal' => false], $journal);
        $sl = array_map(fn ($m) => ['item' => SimulationData::ITEMS[$m['item']]['name'], 'batch' => $m['batch'], 'qty' => $m['qty'], 'unit' => SimulationData::ITEMS[$m['item']]['unit'], 'reversal' => false], $moves);

        if ($cancelled) {
            foreach ($gl as $row) {
                $gl[] = ['debit' => $row['credit'], 'credit' => $row['debit'], 'reversal' => true] + $row;
            }
            foreach ($sl as $row) {
                $sl[] = ['qty' => -$row['qty'], 'reversal' => true] + $row;
            }
        }

        $note = match (true) {
            ! $journal && ! $moves => $doc['type'] === 'quality_check'
                ? "Tidak menulis jurnal. Saat difinalkan dengan hasil lulus, bets {$doc['batch']} dilepas dari karantina dan bisa dipilih Surat Jalan."
                : 'Dokumen ini tidak menulis ke buku besar maupun stok. Fungsinya mengunci kesepakatan dan memicu langkah berikutnya.',
            $doc['status'] === 'draft' => 'Belum ada yang ditulis. Saat difinalkan, baris di bawah ini ditulis sekaligus dalam satu transaksi database.',
            $doc['status'] === 'submitted' => 'Sudah ditulis. Baris ledger tidak bisa diubah atau dihapus.',
            default => 'Baris asli tetap ada. Pembatalan menambahkan baris pembalik dengan nilai berlawanan, sehingga saldonya kembali nol.',
        };

        return ['note' => $note, 'journal' => $gl, 'journalTotals' => $this->debitCredit($gl), 'stock' => $sl];
    }

    private function flow(array $doc): array
    {
        $docs = $this->sim->documents();
        $order = array_flip(array_keys($this->types()));
        $root = $doc;
        while (isset($root['source'], $docs[$root['source']])) {
            $root = $docs[$root['source']];
        }

        $steps = [];
        $walk = function (array $d, int $depth) use (&$walk, &$steps, $doc, $order) {
            $visible = $this->can("{$d['type']}.view");
            $current = $d['no'] === $doc['no'];
            $steps[] = [
                'kind' => $visible ? 'doc' : 'locked',
                'typeLabel' => $this->type($d['type'])['label'],
                'no' => $visible ? $d['no'] : null,
                'status' => $visible ? $d['status'] : null,
                'href' => $visible && ! $current ? $this->docHref($d) : null,
                'depth' => min($depth, 5),
                'current' => $current,
            ];

            $next = $this->type($d['type'])['next'];
            if ($current && $d['status'] === 'submitted' && $next && ! $this->sim->hasActiveChild($d)) {
                $steps[] = ['kind' => 'next', 'typeLabel' => $this->type($next)['label'], 'no' => null, 'status' => null, 'href' => null, 'depth' => min($depth + 1, 5), 'current' => false];
            }

            $children = $this->sim->children($d);
            usort($children, fn ($a, $b) => [$order[$a['type']], $a['no']] <=> [$order[$b['type']], $b['no']]);
            foreach ($children as $child) {
                $walk($child, $depth + 1);
            }
        };
        $walk($root, 0);

        return $steps;
    }

    private function typeMeta(string $type): array
    {
        $def = $this->type($type);

        return [
            'key' => $type,
            'label' => $def['label'],
            'indexUrl' => route('documents.index', $type, false),
            'description' => $def['description'],
            'partyLabel' => $def['party'],
            'fromSource' => $def['source'] !== null,
            'createdBy' => $this->roleNames($def['create']),
            'submittedBy' => $this->roleNames($def['submit']),
            'cancelledBy' => $this->roleNames($def['cancel']),
        ];
    }

    private function valueOf(array $doc): array
    {
        $unit = isset($doc['item']) ? SimulationData::ITEMS[$doc['item']]['unit'] : '';

        return match ($doc['type']) {
            'quality_check' => ['kind' => 'text', 'text' => "Bets {$doc['batch']}"],
            'work_order' => ['kind' => 'qty', 'qty' => $doc['target'], 'unit' => $unit],
            'bom' => ['kind' => 'qty', 'qty' => $doc['per'], 'unit' => $unit, 'prefix' => 'per'],
            default => ['kind' => 'money', 'amount' => $this->sim->total($doc)],
        };
    }

    private function partyOf(array $doc): string
    {
        return isset($doc['item']) ? SimulationData::ITEMS[$doc['item']]['name'] : $doc['party'];
    }

    private function docHref(array $doc): string
    {
        return route('documents.show', [$doc['type'], $doc['no']], false);
    }

    private function roleNames(array $roles): string
    {
        return implode(', ', array_map(fn ($r) => SimulationData::ROLES[$r]['short'], $roles));
    }

    /** @param list<array{debit: int, credit: int}> $rows */
    private function debitCredit(array $rows): array
    {
        $debit = array_sum(array_column($rows, 'debit'));
        $credit = array_sum(array_column($rows, 'credit'));

        return ['debit' => $debit, 'credit' => $credit, 'balanced' => $debit === $credit];
    }

    private function hasAnyTransactionRight(): bool
    {
        foreach (array_keys($this->types()) as $key) {
            if ($this->can("{$key}.create") || $this->can("{$key}.submit")) {
                return true;
            }
        }

        return false;
    }

    private function productCount(): int
    {
        return array_sum(array_map(fn ($l) => count($l['variants']), SimulationData::PRODUCT_LINES));
    }

    private function type(string $key): array
    {
        return config("aramu_permissions.documents.{$key}");
    }

    private function types(): array
    {
        return config('aramu_permissions.documents');
    }
}
