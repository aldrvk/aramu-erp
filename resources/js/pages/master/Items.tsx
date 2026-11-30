import { router } from '@inertiajs/react';
import { useState } from 'react';

import { DataTable } from '@/components/erp/DataTable';
import { FilterPills } from '@/components/erp/FilterPills';
import { PageHeader } from '@/components/erp/PageHeader';
import { Button } from '@/components/ui/button';
import { AppLayout } from '@/layouts/AppLayout';
import { useCan } from '@/lib/permissions';

type ProductLine = { key: string; name: string; count: number };
type Product = { code: string; name: string; line: string; lineKey: string; pack: string; shelfLife: string };

export default function Items({ lines, products }: { lines: ProductLine[]; products: Product[] }) {
    const can = useCan();
    const [filter, setFilter] = useState('all');
    const rows = products.filter((p) => filter === 'all' || p.lineKey === filter);

    return (
        <AppLayout title="Item & Produk">
            <div className="flex max-w-[1180px] flex-col gap-4">
                <PageHeader
                    title="Item & Produk"
                    description={`${products.length} varian dari katalog publik ARAMU, dikelompokkan dalam ${lines.length} lini. Masa simpan menentukan tanggal kedaluwarsa bets saat produksi. Hanya Admin yang dapat menambah atau mengubah data master.`}
                    actions={
                        can('master_data.manage') && (
                            <Button variant="primary" onClick={() => router.post('/items')}>
                                Tambah item
                            </Button>
                        )
                    }
                />
                <FilterPills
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
                        { header: 'Kemasan', cell: (p) => <span className="text-ink-soft">{p.pack}</span> },
                        { header: 'Masa simpan', cell: (p) => p.shelfLife },
                    ]}
                />
            </div>
        </AppLayout>
    );
}
