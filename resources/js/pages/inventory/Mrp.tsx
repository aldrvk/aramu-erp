import { DataTable } from '@/components/erp/DataTable';
import { PageHeader } from '@/components/erp/PageHeader';
import { Badge } from '@/components/ui/badge';
import { AppLayout } from '@/layouts/AppLayout';
import { qty } from '@/lib/format';

type Row = { code: string; name: string; unit: string; required: number; available: number; shortage: number };

export default function Mrp({ rows }: { rows: Row[] }) {
    return (
        <AppLayout title="MRP Sederhana">
            <div className="flex flex-col gap-4">
                <PageHeader
                    eyebrow="Perencanaan"
                    title="MRP Sederhana"
                    description="Kebutuhan bahan dari Sales Order terbuka dan BoM final terbaru dibandingkan dengan stok tersedia."
                />
                <DataTable
                    rows={rows}
                    rowKey={(r) => r.code}
                    empty="Tidak ada kebutuhan bahan dari Sales Order terbuka saat ini."
                    columns={[
                        { header: 'Kode', cell: (r) => <span className="code">{r.code}</span> },
                        { header: 'Bahan / kemasan', cell: (r) => <span className="font-semibold">{r.name}</span> },
                        { header: 'Dibutuhkan', align: 'right', cell: (r) => qty(r.required, r.unit) },
                        { header: 'Tersedia', align: 'right', cell: (r) => qty(r.available, r.unit) },
                        { header: 'Kekurangan', align: 'right', cell: (r) => (r.shortage > 0 ? <span className="font-semibold text-rosela">{qty(r.shortage, r.unit)}</span> : '-') },
                        { header: 'Status', cell: (r) => <Badge tone={r.shortage > 0 ? 'danger' : 'final'}>{r.shortage > 0 ? 'Perlu dibeli' : 'Cukup'}</Badge> },
                    ]}
                />
            </div>
        </AppLayout>
    );
}
