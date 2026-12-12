import { router, useForm } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';

import { Card, CardTitle } from '@/components/erp/Card';
import { DataTable } from '@/components/erp/DataTable';
import { PageHeader } from '@/components/erp/PageHeader';
import { Segmented } from '@/components/erp/Segmented';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { FieldError, Input, Label, Select } from '@/components/ui/input';
import { AppLayout } from '@/layouts/AppLayout';

type ProductLine = { key: string; name: string; count: number };
type Product = { id: number; code: string; name: string; line: string; lineKey: string; pack: string; shelfLife: string; active: boolean; selling_price: string | null };
type Uom = { id: number; code: string; name: string };
type Warehouse = { id: number; name: string };

export default function Items({
    lines,
    products,
    canManage = false,
    uoms = [],
    warehouses = [],
}: {
    lines: ProductLine[];
    products: Product[];
    canManage?: boolean;
    uoms?: Uom[];
    warehouses?: Warehouse[];
}) {
    const [filter, setFilter] = useState('all');
    const rows = products.filter((p) => filter === 'all' || p.lineKey === filter);
    const form = useForm({
        code: '',
        name: '',
        item_type: 'finished_good',
        uom_id: uoms[0]?.id ?? 0,
        default_warehouse_id: warehouses[0]?.id ?? 0,
        product_line: lines[0]?.name ?? '',
        shelf_life_months: '12',
        selling_price: '0',
    });

    const addItem = (e: FormEvent) => {
        e.preventDefault();
        form.post('/items', { onSuccess: () => form.reset('code', 'name', 'selling_price') });
    };

    return (
        <AppLayout title="Item & Produk">
            <div className="flex flex-col gap-4">
                <PageHeader
                    eyebrow="Data Master"
                    title="Item & Produk"
                    description={`${products.length} varian dari katalog publik ARAMU dalam ${lines.length} lini, dengan masa simpan yang menentukan tanggal kedaluwarsa bets.`}
                />

                {canManage && (
                    <Card>
                        <CardTitle>Tambah item baru</CardTitle>
                        <form onSubmit={addItem} className="grid grid-cols-[repeat(auto-fill,minmax(180px,1fr))] items-end gap-3">
                            <div className="flex flex-col gap-1">
                                <Label htmlFor="code">Kode</Label>
                                <Input id="code" required value={form.data.code} onChange={(e) => form.setData('code', e.target.value)} />
                                <FieldError id="code-error" message={form.errors.code} />
                            </div>
                            <div className="flex flex-col gap-1">
                                <Label htmlFor="name">Nama</Label>
                                <Input id="name" required value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                                <FieldError id="name-error" message={form.errors.name} />
                            </div>
                            <div className="flex flex-col gap-1">
                                <Label htmlFor="uom_id">Satuan</Label>
                                <Select id="uom_id" required value={form.data.uom_id} onChange={(e) => form.setData('uom_id', Number(e.target.value))}>
                                    {uoms.map((u) => (
                                        <option key={u.id} value={u.id}>
                                            {u.code} — {u.name}
                                        </option>
                                    ))}
                                </Select>
                            </div>
                            <div className="flex flex-col gap-1">
                                <Label htmlFor="warehouse_id">Gudang bawaan</Label>
                                <Select
                                    id="warehouse_id"
                                    required
                                    value={form.data.default_warehouse_id}
                                    onChange={(e) => form.setData('default_warehouse_id', Number(e.target.value))}
                                >
                                    {warehouses.map((w) => (
                                        <option key={w.id} value={w.id}>
                                            {w.name}
                                        </option>
                                    ))}
                                </Select>
                            </div>
                            <div className="flex flex-col gap-1">
                                <Label htmlFor="product_line">Lini</Label>
                                <Input id="product_line" value={form.data.product_line} onChange={(e) => form.setData('product_line', e.target.value)} />
                            </div>
                            <div className="flex flex-col gap-1">
                                <Label htmlFor="shelf_life_months">Masa simpan (bln)</Label>
                                <Input
                                    id="shelf_life_months"
                                    type="number"
                                    min="1"
                                    value={form.data.shelf_life_months}
                                    onChange={(e) => form.setData('shelf_life_months', e.target.value)}
                                />
                            </div>
                            <Button type="submit" variant="primary" disabled={form.processing}>
                                {form.processing ? 'Menyimpan...' : 'Tambah item'}
                            </Button>
                        </form>
                    </Card>
                )}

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
                        { header: 'Status', cell: (p) => <Badge tone={p.active ? 'final' : 'draft'}>{p.active ? 'Aktif' : 'Nonaktif'}</Badge> },
                        ...(canManage
                            ? [
                                  {
                                      header: 'Aksi',
                                      align: 'right' as const,
                                      cell: (p: Product) => (
                                          <Button
                                              type="button"
                                              onClick={() =>
                                                  router.put(`/items/${p.id}`, {
                                                      name: p.name,
                                                      selling_price: p.selling_price ?? 0,
                                                      is_active: !p.active,
                                                  })
                                              }
                                          >
                                              {p.active ? 'Nonaktifkan' : 'Aktifkan'}
                                          </Button>
                                      ),
                                  },
                              ]
                            : []),
                    ]}
                />
            </div>
        </AppLayout>
    );
}
