import { router } from '@inertiajs/react';

import { Card, CardTitle } from '@/components/erp/Card';
import { DataTable } from '@/components/erp/DataTable';
import { PageHeader } from '@/components/erp/PageHeader';
import { Label, Select } from '@/components/ui/input';
import { AppLayout } from '@/layouts/AppLayout';
import { date, qty } from '@/lib/format';

type BatchOption = { id: number; code: string; item: string; status: string };
type Event = { id: number; date: string; voucher: string; type: string; warehouse: string; party: string; qty: number; unit: string };
type Qc = { no: string; date: string; result: string; status: string };
type Props = {
    batches: BatchOption[];
    selected: { id: number; code: string; item: string; status: string; expiry: string | null } | null;
    events: Event[];
    qcs: Qc[];
};

export default function BatchTrace({ batches, selected, events, qcs }: Props) {
    return (
        <AppLayout title="Penelusuran Bets">
            <div className="flex flex-col gap-4">
                <PageHeader eyebrow="Mutu & Gudang" title="Penelusuran Bets" description="Lacak riwayat satu bets dari penerimaan pemasok atau produksi hingga pengiriman ke pelanggan." />

                <Card>
                    <div className="flex flex-wrap items-center gap-3">
                        <Label htmlFor="batch_id">Pilih bets</Label>
                        <Select
                            id="batch_id"
                            className="max-w-[420px]"
                            value={selected ? String(selected.id) : ''}
                            onChange={(e) => router.get('/batch-trace', { batch_id: e.target.value || undefined }, { preserveState: true })}
                        >
                            <option value="">Pilih kode bets...</option>
                            {batches.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {b.code} — {b.item} ({b.status})
                                </option>
                            ))}
                        </Select>
                    </div>
                </Card>

                {selected && (
                    <>
                        <Card>
                            <CardTitle>{selected.code} — {selected.item}</CardTitle>
                            <p className="text-[13.5px] text-redup">
                                Status: <strong className="text-tinta">{selected.status}</strong> · Kedaluwarsa: <strong className="text-tinta">{date(selected.expiry)}</strong>
                            </p>
                        </Card>

                        <DataTable
                            rows={events}
                            rowKey={(r) => String(r.id)}
                            empty="Belum ada mutasi stok untuk bets ini."
                            columns={[
                                { header: 'Tanggal', cell: (r) => date(r.date) },
                                { header: 'Dokumen', cell: (r) => <span className="code">{r.voucher}</span> },
                                { header: 'Jenis', cell: (r) => r.type },
                                { header: 'Pihak / Produk', cell: (r) => r.party },
                                { header: 'Gudang', cell: (r) => r.warehouse },
                                { header: 'Qty', align: 'right', cell: (r) => qty(r.qty, r.unit) },
                            ]}
                        />

                        {qcs.length > 0 && (
                            <DataTable
                                rows={qcs}
                                rowKey={(r) => r.no}
                                columns={[
                                    { header: 'Nomor QC', cell: (r) => <span className="code">{r.no}</span> },
                                    { header: 'Tanggal', cell: (r) => date(r.date) },
                                    { header: 'Hasil', cell: (r) => r.result },
                                    { header: 'Status', cell: (r) => r.status },
                                ]}
                            />
                        )}
                    </>
                )}
            </div>
        </AppLayout>
    );
}
