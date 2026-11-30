import { useState } from 'react';

import { DataTable } from '@/components/erp/DataTable';
import { PageHeader } from '@/components/erp/PageHeader';
import { Segmented } from '@/components/erp/Segmented';
import { AppLayout } from '@/layouts/AppLayout';

type ProductLine = { key: string; name: string; count: number };
type Product = { code: string; name: string; line: string; lineKey: string; pack: string; shelfLife: string };

export default function Items({ lines, products }: { lines: ProductLine[]; products: Product[] }) {
    const [filter, setFilter] = useState('all');
    const rows = products.filter((p) => filter === 'all' || p.lineKey === filter);

    return (
        <AppLayout title="Item & Produk">
            <div className="flex flex-col gap-4">
                <PageHeader
                    eyebrow="Data Master"
                    title="Item & Produk"
                    description={`${products.length} varian dari katalog publik ARAMU dalam ${lines.length} lini, dengan masa simpan yang menentukan tanggal kedaluwarsa bets.`}
                />
                <Segmented
                    label="Saring menurut lini produk"
                    value={filter}
                    onChange={setFilter}
                    options={[{ value: 'all', label: `Semua (${products.length})` }, ...lines.map((l) => ({ value: l.key, label: `${l.name} (${l.count})` }))]}
                />
                <DataTable
                    minWidth={720}
                    rows={rows}
                    rowKey={(p) => p.code}
                    columns={[
                        { header: 'Kode', cell: (p) => <span className="code">{p.code}</span> },
                        { header: 'Nama', cell: (p) => <span className="font-semibold">{p.name}</span> },
                        { header: 'Lini', cell: (p) => p.line },
                        { header: 'Kemasan', cell: (p) => <span className="text-redup">{p.pack}</span> },
                        { header: 'Masa simpan', cell: (p) => p.shelfLife },
                    ]}
                />
            </div>
        </AppLayout>
    );
}
