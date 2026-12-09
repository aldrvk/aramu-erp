import { useState } from 'react';

import { DataTable } from '@/components/erp/DataTable';
import { KpiStrip } from '@/components/erp/KpiStrip';
import { PageHeader } from '@/components/erp/PageHeader';
import { Segmented } from '@/components/erp/Segmented';
import { Badge } from '@/components/ui/badge';
import { AppLayout } from '@/layouts/AppLayout';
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
type Filter = 'all' | Batch['group'];

const STATE = {
    available: { label: 'Tersedia', tone: 'final' },
    quarantine: { label: 'Karantina QC', tone: 'warn' },
    rejected: { label: 'Ditolak QC', tone: 'danger' },
    expiring: { label: 'Segera kedaluwarsa', tone: 'expiring' },
} as const;

export default function Stock({ tiles, batches }: { tiles: Tile[]; batches: Batch[] }) {
    const [filter, setFilter] = useState<Filter>('all');
    const rows = batches.filter((b) => filter === 'all' || b.group === filter);

    return (
        <AppLayout title="Stok & Bets">
            <div className="flex flex-col gap-4">
                <PageHeader
                    eyebrow="Gudang"
                    title="Stok & Bets"
                    description="Saldo per item, gudang, dan bets, dengan kolom FEFO yang menunjukkan bets yang keluar lebih dulu."
                />
                <KpiStrip tiles={tiles} />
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
            </div>
        </AppLayout>
    );
}
