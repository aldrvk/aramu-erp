import { router } from '@inertiajs/react';
import { useState } from 'react';

import { Card } from '@/components/erp/Card';
import { DataTable } from '@/components/erp/DataTable';
import { KpiStrip } from '@/components/erp/KpiStrip';
import { PageHeader } from '@/components/erp/PageHeader';
import { Segmented } from '@/components/erp/Segmented';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label, Select } from '@/components/ui/input';
import { AppLayout } from '@/layouts/AppLayout';
import { downloadCsv } from '@/lib/csv';
import { NONE, date, qty, rupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Tile } from '@/types';

type Batch = {
    item: string;
    warehouse: string;
    batch: string;
    expiry: string | null;
    daysLeft: number | null;
    qty: number;
    unit: string;
    value: number;
    fefoRank: number | null;
    state: 'available' | 'quarantine' | 'rejected' | 'expiring';
    group: 'raw' | 'finished';
};
type ItemOption = { id: number; code: string; name: string };
type CardRow = { id: number; date: string; voucher: string; warehouse: string; batch: string; qty: number; unit: string; value: number; balance: number };
type Filter = 'all' | Batch['group'];

const STATE = {
    available: { label: 'Tersedia', tone: 'final' },
    quarantine: { label: 'Karantina QC', tone: 'warn' },
    rejected: { label: 'Ditolak QC', tone: 'danger' },
    expiring: { label: 'Segera kedaluwarsa', tone: 'expiring' },
} as const;

export default function Stock({
    tiles,
    batches,
    items = [],
    selectedItemId = null,
    stockCard = [],
}: {
    tiles: Tile[];
    batches: Batch[];
    items?: ItemOption[];
    selectedItemId?: number | null;
    stockCard?: CardRow[];
}) {
    const [filter, setFilter] = useState<Filter>('all');
    const rows = batches.filter((b) => filter === 'all' || b.group === filter);

    return (
        <AppLayout title="Stok & Bets">
            <div className="flex flex-col gap-4">
                <PageHeader
                    eyebrow="Gudang"
                    title="Stok & Bets"
                    description="Saldo per item, gudang, dan bets, dengan kolom FEFO dan kartu stok per item."
                    actions={
                        <Button
                            type="button"
                            onClick={() =>
                                downloadCsv(
                                    'stok-bets.csv',
                                    ['Item', 'Gudang', 'Bets', 'Kedaluwarsa', 'Qty', 'Satuan', 'Nilai', 'FEFO', 'Status'],
                                    rows.map((b) => [b.item, b.warehouse, b.batch, b.expiry ?? '-', b.qty, b.unit, b.value, b.fefoRank ?? '-', STATE[b.state].label]),
                                )
                            }
                        >
                            Ekspor CSV
                        </Button>
                    }
                />
                <KpiStrip tiles={tiles} />
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <Segmented
                        label="Saring menurut jenis item"
                        value={filter}
                        onChange={setFilter}
                        options={[
                            { value: 'all', label: 'Semua bets' },
                            { value: 'raw', label: 'Bahan dan kemasan' },
                            { value: 'finished', label: 'Barang jadi' },
                        ]}
                    />
                    <div className="flex items-center gap-2">
                        <Label htmlFor="item_id">Kartu stok</Label>
                        <Select
                            id="item_id"
                            value={selectedItemId ? String(selectedItemId) : ''}
                            onChange={(e) => router.get('/stock', { item_id: e.target.value || undefined }, { preserveState: true })}
                        >
                            <option value="">Pilih item...</option>
                            {items.map((it) => (
                                <option key={it.id} value={it.id}>
                                    {it.code} — {it.name}
                                </option>
                            ))}
                        </Select>
                    </div>
                </div>
                <DataTable
                    minWidth={980}
                    rows={rows}
                    rowKey={(b) => `${b.item}-${b.batch}`}
                    empty="Tidak ada bets dengan saldo di kelompok ini."
                    columns={[
                        { header: 'Item', cell: (b) => <span className="font-semibold">{b.item}</span> },
                        { header: 'Gudang', cell: (b) => <span className="text-redup">{b.warehouse}</span> },
                        { header: 'Bets', cell: (b) => <span className="code">{b.batch}</span> },
                        { header: 'Kedaluwarsa', cell: (b) => date(b.expiry) },
                        {
                            header: 'Sisa',
                            align: 'right',
                            cell: (b) => (
                                <span className={cn(b.daysLeft !== null && b.daysLeft <= 60 ? 'font-semibold text-rosela' : 'text-redup')}>
                                    {b.daysLeft === null ? NONE : `${b.daysLeft} hari`}
                                </span>
                            ),
                        },
                        { header: 'Qty', align: 'right', cell: (b) => <span className="font-semibold">{qty(b.qty, b.unit)}</span> },
                        { header: 'Nilai', align: 'right', cell: (b) => rupiah(b.value) },
                        { header: 'FEFO', align: 'right', cell: (b) => <span className="font-mono">{b.fefoRank ?? NONE}</span> },
                        { header: 'Status', cell: (b) => <Badge tone={STATE[b.state].tone}>{STATE[b.state].label}</Badge> },
                    ]}
                />

                {selectedItemId && (
                    <Card>
                        <h2 className="mb-3 text-[15px] font-semibold">Kartu stok</h2>
                        <DataTable
                            rows={stockCard}
                            rowKey={(r) => String(r.id)}
                            empty="Belum ada mutasi stok untuk item ini."
                            columns={[
                                { header: 'Tanggal', cell: (r) => date(r.date) },
                                { header: 'Dokumen', cell: (r) => <span className="code">{r.voucher}</span> },
                                { header: 'Gudang', cell: (r) => r.warehouse },
                                { header: 'Bets', cell: (r) => <span className="code">{r.batch}</span> },
                                { header: 'Mutasi', align: 'right', cell: (r) => qty(r.qty, r.unit) },
                                { header: 'Nilai', align: 'right', cell: (r) => rupiah(r.value) },
                                { header: 'Saldo', align: 'right', cell: (r) => <span className="font-semibold">{qty(r.balance, r.unit)}</span> },
                            ]}
                        />
                    </Card>
                )}
            </div>
        </AppLayout>
    );
}
