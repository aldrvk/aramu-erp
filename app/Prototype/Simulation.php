<?php

namespace App\Prototype;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Perhitungan ledger di atas data simulasi: jurnal dan mutasi stok per dokumen, saldo per bets,
 * karantina, dan saldo akun. Meniru perilaku yang nanti dikerjakan GeneralLedger dan StockLedger (M2).
 * Uang dalam rupiah bulat (int), jadi tidak ada float.
 */
class Simulation
{
    /** @var array<string, array<string, mixed>>|null */
    private ?array $docs = null;

    /** @return array<string, array<string, mixed>> nomor => dokumen */
    public function documents(): array
    {
        return $this->docs ??= array_column(SimulationData::documents(), null, 'no');
    }

    /** @return list<array<string, mixed>> */
    public function ofType(string $type): array
    {
        return array_values(array_filter($this->documents(), fn ($d) => $d['type'] === $type));
    }

    public function find(string $type, string $no): array
    {
        $doc = $this->documents()[$no] ?? null;

        if ($doc === null || $doc['type'] !== $type) {
            throw new NotFoundHttpException("Dokumen {$no} tidak ditemukan.");
        }

        return $doc;
    }

    /** @return list<array<string, mixed>> */
    public function children(array $doc): array
    {
        return array_values(array_filter($this->documents(), fn ($d) => ($d['source'] ?? null) === $doc['no']));
    }

    public function hasActiveChild(array $doc): bool
    {
        $next = config("aramu_permissions.documents.{$doc['type']}.next");

        foreach ($this->children($doc) as $child) {
            if ($child['type'] === $next && $child['status'] !== 'cancelled') {
                return true;
            }
        }

        return false;
    }

    /** PPN 12% x DPP nilai lain 11/12 = 11% dari DPP, dibulatkan ke rupiah terdekat. */
    public static function ppn(int $base): int
    {
        return intdiv($base * 11 + 50, 100);
    }

    public function subtotal(array $doc): int
    {
        return array_sum(array_map(fn ($l) => $l['qty'] * $l['rate'], $doc['lines'] ?? []));
    }

    public function consumed(array $doc): int
    {
        $out = array_filter($doc['lines'] ?? [], fn ($l) => $l['direction'] < 0);

        return array_sum(array_map(fn ($l) => $l['qty'] * $l['rate'], $out));
    }

    public function total(array $doc): int
    {
        $base = $this->subtotal($doc);

        return match ($doc['type']) {
            'purchase_order', 'sales_order', 'purchase_invoice', 'sales_invoice' => $base + self::ppn($base),
            'supplier_payment', 'customer_payment' => $doc['amount'],
            'production_entry' => $this->consumed($doc),
            default => $base,
        };
    }

    /** @return list<array{0: string, 1: int, 2: int}> [akun, debit, kredit] */
    public function journal(array $doc): array
    {
        $v = $this->subtotal($doc);

        return match ($doc['type']) {
            'goods_receipt' => [['1301', $v, 0], ['2102', 0, $v]],
            'purchase_invoice' => [['2102', $v, 0], ['1401', self::ppn($v), 0], ['2101', 0, $v + self::ppn($v)]],
            'supplier_payment' => [['2101', $doc['amount'], 0], ['1102', 0, $doc['amount']]],
            'production_entry' => [['1302', $this->consumed($doc), 0], ['1301', 0, $this->consumed($doc)]],
            'delivery_note' => [['5101', $v, 0], ['1302', 0, $v]],
            'stock_adjustment' => [['5201', $v, 0], ['1302', 0, $v]],
            'sales_invoice' => [['1201', $v + self::ppn($v), 0], ['4101', 0, $v], ['2201', 0, self::ppn($v)]],
            'customer_payment' => [['1102', $doc['amount'], 0], ['1201', 0, $doc['amount']]],
            default => [],
        };
    }

    /** @return list<array{item: string, batch: ?string, expiry: ?string, qty: int}> qty bertanda */
    public function stockMoves(array $doc): array
    {
        if (! in_array($doc['type'], ['goods_receipt', 'production_entry', 'delivery_note', 'stock_adjustment'], true)) {
            return [];
        }

        return array_map(fn ($l) => [
            'item' => $l['item'],
            'batch' => $l['batch'],
            'expiry' => $l['expiry'],
            'qty' => ($doc['type'] === 'goods_receipt' ? 1 : ($l['direction'] ?: -1)) * $l['qty'],
        ], $doc['lines']);
    }

    /** @return array<string, array{item: string, batch: string, expiry: ?string, qty: int}> "item|bets" => saldo */
    public function balances(): array
    {
        $balances = [];
        $add = function (string $item, string $batch, ?string $expiry, int $qty) use (&$balances) {
            $key = "{$item}|{$batch}";
            $balances[$key] ??= ['item' => $item, 'batch' => $batch, 'expiry' => $expiry, 'qty' => 0];
            $balances[$key]['qty'] += $qty;
        };

        foreach (SimulationData::OPENING_STOCK as [$item, $batch, $expiry, $qty]) {
            $add($item, $batch, $expiry, $qty);
        }

        foreach ($this->submitted() as $doc) {
            foreach ($this->stockMoves($doc) as $m) {
                $add($m['item'], $m['batch'], $m['expiry'], $m['qty']);
            }
        }

        return $balances;
    }

    /** Bets hasil produksi final yang belum punya Pemeriksaan QC final. @return list<string> */
    public function quarantined(): array
    {
        $held = [];

        foreach ($this->submitted() as $doc) {
            if ($doc['type'] === 'production_entry') {
                foreach ($doc['lines'] as $l) {
                    if ($l['direction'] > 0) {
                        $held[$l['batch']] = true;
                    }
                }
            }
        }

        foreach ($this->submitted() as $doc) {
            if ($doc['type'] === 'quality_check') {
                unset($held[$doc['batch']]);
            }
        }

        return array_keys($held);
    }

    /** Saldo bersih per akun (debit positif, kredit negatif), termasuk saldo awal. @return array<string, int> */
    public function accountBalances(): array
    {
        $totals = [];
        $add = function (string $acc, int $dr, int $cr) use (&$totals) {
            $totals[$acc] = ($totals[$acc] ?? 0) + $dr - $cr;
        };

        foreach ($this->openingJournal() as [$acc, $dr, $cr]) {
            $add($acc, $dr, $cr);
        }

        foreach ($this->submitted() as $doc) {
            foreach ($this->journal($doc) as [$acc, $dr, $cr]) {
                $add($acc, $dr, $cr);
            }
        }

        return $totals;
    }

    public static function daysUntil(string $date): int
    {
        return (int) (new \DateTimeImmutable(SimulationData::TODAY))->diff(new \DateTimeImmutable($date))->format('%r%a');
    }

    /** @return list<array{0: string, 1: int, 2: int}> */
    private function openingJournal(): array
    {
        $raw = 0;
        $finished = 0;

        foreach (SimulationData::OPENING_STOCK as [$item, , , $qty]) {
            $value = $qty * SimulationData::ITEMS[$item]['cost'];
            empty(SimulationData::ITEMS[$item]['finished']) ? $raw += $value : $finished += $value;
        }

        $cash = SimulationData::OPENING_CASH;

        return [
            ['1101', $cash['1101'], 0],
            ['1102', $cash['1102'], 0],
            ['1301', $raw, 0],
            ['1302', $finished, 0],
            ['3101', 0, array_sum($cash) + $raw + $finished],
        ];
    }

    /** @return list<array<string, mixed>> */
    private function submitted(): array
    {
        return array_values(array_filter($this->documents(), fn ($d) => $d['status'] === 'submitted'));
    }
}
