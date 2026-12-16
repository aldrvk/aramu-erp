import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { Card, CardTitle } from '@/components/erp/Card';
import { DataTable } from '@/components/erp/DataTable';
import { PageHeader } from '@/components/erp/PageHeader';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label, Select } from '@/components/ui/input';
import { AppLayout } from '@/layouts/AppLayout';
import { qty } from '@/lib/format';

type Row = { item_id: number; code: string; name: string; unit: string; required: number; min_stock: number; available: number; shortage: number };
type Supplier = { id: number; name: string };

export default function Mrp({
    rows,
    canCreatePo = false,
    suppliers = [],
}: {
    rows: Row[];
    canCreatePo?: boolean;
    suppliers?: Supplier[];
}) {
    const hasShortage = rows.some((r) => r.shortage > 0);
    const form = useForm({ supplier_id: suppliers[0]?.id ?? 0 });

    const createPo = (e: FormEvent) => {
        e.preventDefault();
        form.post('/mrp/create-po');
    };

    return (
        <AppLayout title="MRP Sederhana">
            <div className="flex flex-col gap-4">
                <PageHeader
                    eyebrow="Perencanaan"
                    title="MRP Sederhana"
                    description="Kebutuhan bahan dari Sales Order terbuka + stok minimum dibandingkan dengan stok tersedia."
                />

                {canCreatePo && hasShortage && suppliers.length > 0 && (
                    <Card>
                        <CardTitle>Buat Purchase Order dari kekurangan</CardTitle>
                        <form onSubmit={createPo} className="flex flex-wrap items-end gap-3">
                            <div className="flex min-w-[240px] flex-col gap-1">
                                <Label htmlFor="supplier_id">Pemasok tujuan</Label>
                                <Select id="supplier_id" value={form.data.supplier_id} onChange={(e) => form.setData('supplier_id', Number(e.target.value))}>
                                    {suppliers.map((s) => (
                                        <option key={s.id} value={s.id}>
                                            {s.name}
                                        </option>
                                    ))}
                                </Select>
                            </div>
                            <Button type="submit" variant="primary" disabled={form.processing}>
                                {form.processing ? 'Membuat...' : 'Buat draf PO'}
                            </Button>
                        </form>
                    </Card>
                )}

                <DataTable
                    rows={rows}
                    rowKey={(r) => r.code}
                    empty="Tidak ada kebutuhan bahan dari Sales Order terbuka maupun stok minimum saat ini."
                    columns={[
                        { header: 'Kode', cell: (r) => <span className="code">{r.code}</span> },
                        { header: 'Bahan / kemasan', cell: (r) => <span className="font-semibold">{r.name}</span> },
                        { header: 'Dibutuhkan (SO)', align: 'right', cell: (r) => qty(r.required, r.unit) },
                        { header: 'Stok min', align: 'right', cell: (r) => (r.min_stock > 0 ? qty(r.min_stock, r.unit) : '-') },
                        { header: 'Tersedia', align: 'right', cell: (r) => qty(r.available, r.unit) },
                        { header: 'Kekurangan', align: 'right', cell: (r) => (r.shortage > 0 ? <span className="font-semibold text-rosela">{qty(r.shortage, r.unit)}</span> : '-') },
                        { header: 'Status', cell: (r) => <Badge tone={r.shortage > 0 ? 'danger' : 'final'}>{r.shortage > 0 ? 'Perlu dibeli' : 'Cukup'}</Badge> },
                    ]}
                />
            </div>
        </AppLayout>
    );
}
