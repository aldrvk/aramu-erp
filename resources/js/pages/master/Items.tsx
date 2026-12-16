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
type Product = {
    id: number;
    code: string;
    name: string;
    line: string;
    lineKey: string;
    pack: string;
    shelfLife: string;
    active: boolean;
    selling_price: string | null;
    min_stock?: string;
};
type Uom = { id: number; code: string; name: string };
type Warehouse = { id: number; code: string; name: string; is_active: boolean };
type Party = { id: number; code: string; name: string; phone: string | null; is_active: boolean };
type Account = { id: number; code: string; name: string; account_type: string; is_active: boolean };
type Conversion = { id: number; from_code: string; to_code: string; factor: string };
type Tab = 'items' | 'suppliers' | 'customers' | 'warehouses' | 'accounts' | 'conversions';

export default function Items({
    lines,
    products,
    canManage = false,
    uoms = [],
    warehouses = [],
    suppliers = [],
    customers = [],
    accounts = [],
    conversions = [],
}: {
    lines: ProductLine[];
    products: Product[];
    canManage?: boolean;
    uoms?: Uom[];
    warehouses?: Warehouse[];
    suppliers?: Party[];
    customers?: Party[];
    accounts?: Account[];
    conversions?: Conversion[];
}) {
    const [tab, setTab] = useState<Tab>('items');
    const [filter, setFilter] = useState('all');
    const [editingItem, setEditingItem] = useState<Product | null>(null);
    const rows = products.filter((p) => filter === 'all' || p.lineKey === filter);

    const itemForm = useForm({
        code: '',
        name: '',
        item_type: 'finished_good',
        uom_id: uoms[0]?.id ?? 0,
        default_warehouse_id: warehouses[0]?.id ?? 0,
        product_line: lines[0]?.name ?? '',
        shelf_life_months: '12',
        selling_price: '0',
    });

    const editForm = useForm({ name: '', selling_price: '0', min_stock: '0', is_active: true });

    const addItem = (e: FormEvent) => {
        e.preventDefault();
        itemForm.post('/items', { onSuccess: () => itemForm.reset('code', 'name', 'selling_price') });
    };

    const startEditItem = (p: Product) => {
        setEditingItem(p);
        editForm.setData({
            name: p.name,
            selling_price: p.selling_price ?? '0',
            min_stock: p.min_stock ?? '0',
            is_active: p.active,
        });
    };

    const saveEditItem = (e: FormEvent) => {
        e.preventDefault();
        if (!editingItem) return;
        editForm.put(`/items/${editingItem.id}`, { onSuccess: () => setEditingItem(null) });
    };

    return (
        <AppLayout title="Data Master">
            <div className="flex flex-col gap-4">
                <PageHeader
                    eyebrow="Data Master"
                    title="Item & Data Master"
                    description={`${products.length} varian produk jadi, ${suppliers.length} pemasok, ${customers.length} pelanggan, ${warehouses.length} gudang, dan ${accounts.length} akun.`}
                />

                <Segmented
                    label="Pilih kelompok data master"
                    value={tab}
                    onChange={setTab}
                    options={[
                        { value: 'items', label: `Item (${products.length})` },
                        { value: 'suppliers', label: `Pemasok (${suppliers.length})` },
                        { value: 'customers', label: `Pelanggan (${customers.length})` },
                        { value: 'warehouses', label: `Gudang (${warehouses.length})` },
                        { value: 'accounts', label: `Akun (${accounts.length})` },
                        { value: 'conversions', label: `Konversi (${conversions.length})` },
                    ]}
                />

                {tab === 'items' && (
                    <>
                        {canManage && editingItem && (
                            <Card>
                                <CardTitle>Ubah item {editingItem.code}</CardTitle>
                                <form onSubmit={saveEditItem} className="grid grid-cols-[repeat(auto-fill,minmax(180px,1fr))] items-end gap-3">
                                    <div className="flex flex-col gap-1">
                                        <Label htmlFor="edit-item-name">Nama</Label>
                                        <Input id="edit-item-name" required value={editForm.data.name} onChange={(e) => editForm.setData('name', e.target.value)} />
                                    </div>
                                    <div className="flex flex-col gap-1">
                                        <Label htmlFor="edit-item-price">Harga jual</Label>
                                        <Input
                                            id="edit-item-price"
                                            type="number"
                                            min="0"
                                            value={editForm.data.selling_price}
                                            onChange={(e) => editForm.setData('selling_price', e.target.value)}
                                        />
                                    </div>
                                    <div className="flex flex-col gap-1">
                                        <Label htmlFor="edit-item-min">Stok minimum</Label>
                                        <Input
                                            id="edit-item-min"
                                            type="number"
                                            min="0"
                                            step="any"
                                            value={editForm.data.min_stock}
                                            onChange={(e) => editForm.setData('min_stock', e.target.value)}
                                        />
                                    </div>
                                    <div className="flex gap-2">
                                        <Button type="submit" variant="primary" disabled={editForm.processing}>
                                            Simpan
                                        </Button>
                                        <Button type="button" onClick={() => setEditingItem(null)}>
                                            Batal
                                        </Button>
                                    </div>
                                </form>
                            </Card>
                        )}
                        {canManage && !editingItem && (
                            <Card>
                                <CardTitle>Tambah item baru</CardTitle>
                                <form onSubmit={addItem} className="grid grid-cols-[repeat(auto-fill,minmax(180px,1fr))] items-end gap-3">
                                    <div className="flex flex-col gap-1">
                                        <Label htmlFor="code">Kode</Label>
                                        <Input id="code" required value={itemForm.data.code} onChange={(e) => itemForm.setData('code', e.target.value)} />
                                        <FieldError id="code-error" message={itemForm.errors.code} />
                                    </div>
                                    <div className="flex flex-col gap-1">
                                        <Label htmlFor="name">Nama</Label>
                                        <Input id="name" required value={itemForm.data.name} onChange={(e) => itemForm.setData('name', e.target.value)} />
                                        <FieldError id="name-error" message={itemForm.errors.name} />
                                    </div>
                                    <div className="flex flex-col gap-1">
                                        <Label htmlFor="uom_id">Satuan</Label>
                                        <Select id="uom_id" required value={itemForm.data.uom_id} onChange={(e) => itemForm.setData('uom_id', Number(e.target.value))}>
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
                                            value={itemForm.data.default_warehouse_id}
                                            onChange={(e) => itemForm.setData('default_warehouse_id', Number(e.target.value))}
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
                                        <Input id="product_line" value={itemForm.data.product_line} onChange={(e) => itemForm.setData('product_line', e.target.value)} />
                                    </div>
                                    <div className="flex flex-col gap-1">
                                        <Label htmlFor="shelf_life_months">Masa simpan (bln)</Label>
                                        <Input
                                            id="shelf_life_months"
                                            type="number"
                                            min="1"
                                            value={itemForm.data.shelf_life_months}
                                            onChange={(e) => itemForm.setData('shelf_life_months', e.target.value)}
                                        />
                                    </div>
                                    <Button type="submit" variant="primary" disabled={itemForm.processing}>
                                        {itemForm.processing ? 'Menyimpan...' : 'Tambah item'}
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
                                                  <div className="flex justify-end gap-2">
                                                      <Button type="button" onClick={() => startEditItem(p)}>
                                                          Ubah
                                                      </Button>
                                                      <Button
                                                          type="button"
                                                          onClick={() =>
                                                              router.put(`/items/${p.id}`, {
                                                                  name: p.name,
                                                                  selling_price: p.selling_price ?? 0,
                                                                  min_stock: p.min_stock ?? 0,
                                                                  is_active: !p.active,
                                                              })
                                                          }
                                                      >
                                                          {p.active ? 'Nonaktifkan' : 'Aktifkan'}
                                                      </Button>
                                                  </div>
                                              ),
                                          },
                                      ]
                                    : []),
                            ]}
                        />
                    </>
                )}

                {tab === 'suppliers' && <PartyTab title="pemasok" baseUrl="/master/suppliers" rows={suppliers} canManage={canManage} />}
                {tab === 'customers' && <PartyTab title="pelanggan" baseUrl="/master/customers" rows={customers} canManage={canManage} />}
                {tab === 'warehouses' && <WarehouseTab rows={warehouses} canManage={canManage} />}
                {tab === 'accounts' && <AccountTab rows={accounts} canManage={canManage} />}
                {tab === 'conversions' && <ConversionTab uoms={uoms} rows={conversions} canManage={canManage} />}
            </div>
        </AppLayout>
    );
}

function PartyTab({ title, baseUrl, rows, canManage }: { title: string; baseUrl: string; rows: Party[]; canManage: boolean }) {
    const [editing, setEditing] = useState<Party | null>(null);
    const form = useForm({ code: '', name: '', phone: '' });
    const editForm = useForm({ name: '', phone: '', is_active: true });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(baseUrl, { onSuccess: () => form.reset() });
    };

    return (
        <div className="flex flex-col gap-4">
            {canManage && editing && (
                <Card>
                    <CardTitle>Ubah {title} {editing.code}</CardTitle>
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            editForm.put(`${baseUrl}/${editing.id}`, { onSuccess: () => setEditing(null) });
                        }}
                        className="grid grid-cols-[repeat(auto-fill,minmax(180px,1fr))] items-end gap-3"
                    >
                        <div className="flex flex-col gap-1">
                            <Label htmlFor={`edit-${title}-name`}>Nama</Label>
                            <Input id={`edit-${title}-name`} required value={editForm.data.name} onChange={(e) => editForm.setData('name', e.target.value)} />
                        </div>
                        <div className="flex flex-col gap-1">
                            <Label htmlFor={`edit-${title}-phone`}>Telepon</Label>
                            <Input id={`edit-${title}-phone`} value={editForm.data.phone} onChange={(e) => editForm.setData('phone', e.target.value)} />
                        </div>
                        <div className="flex gap-2">
                            <Button type="submit" variant="primary" disabled={editForm.processing}>
                                Simpan
                            </Button>
                            <Button type="button" onClick={() => setEditing(null)}>
                                Batal
                            </Button>
                        </div>
                    </form>
                </Card>
            )}
            {canManage && !editing && (
                <Card>
                    <CardTitle>Tambah {title}</CardTitle>
                    <form onSubmit={submit} className="grid grid-cols-[repeat(auto-fill,minmax(180px,1fr))] items-end gap-3">
                        <div className="flex flex-col gap-1">
                            <Label htmlFor={`${title}-code`}>Kode</Label>
                            <Input id={`${title}-code`} required value={form.data.code} onChange={(e) => form.setData('code', e.target.value)} />
                        </div>
                        <div className="flex flex-col gap-1">
                            <Label htmlFor={`${title}-name`}>Nama</Label>
                            <Input id={`${title}-name`} required value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                        </div>
                        <div className="flex flex-col gap-1">
                            <Label htmlFor={`${title}-phone`}>Telepon (opsional)</Label>
                            <Input id={`${title}-phone`} value={form.data.phone} onChange={(e) => form.setData('phone', e.target.value)} />
                        </div>
                        <Button type="submit" variant="primary" disabled={form.processing}>
                            Tambah
                        </Button>
                    </form>
                </Card>
            )}
            <DataTable
                rows={rows}
                rowKey={(r) => r.code}
                columns={[
                    { header: 'Kode', cell: (r) => <span className="code">{r.code}</span> },
                    { header: 'Nama', cell: (r) => <span className="font-semibold">{r.name}</span> },
                    { header: 'Telepon', cell: (r) => r.phone ?? '-' },
                    { header: 'Status', cell: (r) => <Badge tone={r.is_active ? 'final' : 'draft'}>{r.is_active ? 'Aktif' : 'Nonaktif'}</Badge> },
                    ...(canManage
                        ? [
                              {
                                  header: 'Aksi',
                                  align: 'right' as const,
                                  cell: (r: Party) => (
                                      <div className="flex justify-end gap-2">
                                          <Button
                                              type="button"
                                              onClick={() => {
                                                  setEditing(r);
                                                  editForm.setData({ name: r.name, phone: r.phone ?? '', is_active: r.is_active });
                                              }}
                                          >
                                              Ubah
                                          </Button>
                                          <Button type="button" onClick={() => router.put(`${baseUrl}/${r.id}`, { name: r.name, phone: r.phone, is_active: !r.is_active })}>
                                              {r.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                                          </Button>
                                      </div>
                                  ),
                              },
                          ]
                        : []),
                ]}
            />
        </div>
    );
}

function WarehouseTab({ rows, canManage }: { rows: Warehouse[]; canManage: boolean }) {
    const form = useForm({ code: '', name: '' });
    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/master/warehouses', { onSuccess: () => form.reset() });
    };

    return (
        <div className="flex flex-col gap-4">
            {canManage && (
                <Card>
                    <CardTitle>Tambah gudang</CardTitle>
                    <form onSubmit={submit} className="grid grid-cols-[repeat(auto-fill,minmax(180px,1fr))] items-end gap-3">
                        <div className="flex flex-col gap-1">
                            <Label htmlFor="wh-code">Kode</Label>
                            <Input id="wh-code" required value={form.data.code} onChange={(e) => form.setData('code', e.target.value)} />
                        </div>
                        <div className="flex flex-col gap-1">
                            <Label htmlFor="wh-name">Nama</Label>
                            <Input id="wh-name" required value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                        </div>
                        <Button type="submit" variant="primary" disabled={form.processing}>
                            Tambah
                        </Button>
                    </form>
                </Card>
            )}
            <DataTable
                rows={rows}
                rowKey={(r) => r.code}
                columns={[
                    { header: 'Kode', cell: (r) => <span className="code">{r.code}</span> },
                    { header: 'Nama', cell: (r) => <span className="font-semibold">{r.name}</span> },
                    { header: 'Status', cell: (r) => <Badge tone={r.is_active ? 'final' : 'draft'}>{r.is_active ? 'Aktif' : 'Nonaktif'}</Badge> },
                    ...(canManage
                        ? [
                              {
                                  header: 'Aksi',
                                  align: 'right' as const,
                                  cell: (r: Warehouse) => (
                                      <Button type="button" onClick={() => router.put(`/master/warehouses/${r.id}`, { name: r.name, is_active: !r.is_active })}>
                                          {r.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                                      </Button>
                                  ),
                              },
                          ]
                        : []),
                ]}
            />
        </div>
    );
}

function AccountTab({ rows, canManage }: { rows: Account[]; canManage: boolean }) {
    const form = useForm({ code: '', name: '', account_type: 'asset' });
    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/master/accounts', { onSuccess: () => form.reset('code', 'name') });
    };

    return (
        <div className="flex flex-col gap-4">
            {canManage && (
                <Card>
                    <CardTitle>Tambah akun</CardTitle>
                    <form onSubmit={submit} className="grid grid-cols-[repeat(auto-fill,minmax(180px,1fr))] items-end gap-3">
                        <div className="flex flex-col gap-1">
                            <Label htmlFor="acc-code">Kode</Label>
                            <Input id="acc-code" required value={form.data.code} onChange={(e) => form.setData('code', e.target.value)} />
                        </div>
                        <div className="flex flex-col gap-1">
                            <Label htmlFor="acc-name">Nama</Label>
                            <Input id="acc-name" required value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                        </div>
                        <div className="flex flex-col gap-1">
                            <Label htmlFor="acc-type">Jenis</Label>
                            <Select id="acc-type" value={form.data.account_type} onChange={(e) => form.setData('account_type', e.target.value)}>
                                <option value="asset">Aset</option>
                                <option value="liability">Kewajiban</option>
                                <option value="equity">Modal</option>
                                <option value="income">Pendapatan</option>
                                <option value="expense">Beban</option>
                            </Select>
                        </div>
                        <Button type="submit" variant="primary" disabled={form.processing}>
                            Tambah
                        </Button>
                    </form>
                </Card>
            )}
            <DataTable
                rows={rows}
                rowKey={(r) => r.code}
                columns={[
                    { header: 'Kode', cell: (r) => <span className="code">{r.code}</span> },
                    { header: 'Nama', cell: (r) => <span className="font-semibold">{r.name}</span> },
                    { header: 'Jenis', cell: (r) => r.account_type },
                    { header: 'Status', cell: (r) => <Badge tone={r.is_active ? 'final' : 'draft'}>{r.is_active ? 'Aktif' : 'Nonaktif'}</Badge> },
                    ...(canManage
                        ? [
                              {
                                  header: 'Aksi',
                                  align: 'right' as const,
                                  cell: (r: Account) => (
                                      <Button type="button" onClick={() => router.put(`/master/accounts/${r.id}`, { name: r.name, is_active: !r.is_active })}>
                                          {r.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                                      </Button>
                                  ),
                              },
                          ]
                        : []),
                ]}
            />
        </div>
    );
}

function ConversionTab({ uoms, rows, canManage }: { uoms: Uom[]; rows: Conversion[]; canManage: boolean }) {
    const form = useForm({ from_uom_id: uoms[0]?.id ?? 0, to_uom_id: uoms[1]?.id ?? uoms[0]?.id ?? 0, factor: '1' });

    return (
        <div className="flex flex-col gap-4">
            {canManage && uoms.length > 1 && (
                <Card>
                    <CardTitle>Tambah konversi satuan</CardTitle>
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            form.post('/master/conversions');
                        }}
                        className="grid grid-cols-[repeat(auto-fill,minmax(170px,1fr))] items-end gap-3"
                    >
                        <div className="flex flex-col gap-1">
                            <Label htmlFor="conv-from">Dari satuan</Label>
                            <Select id="conv-from" value={form.data.from_uom_id} onChange={(e) => form.setData('from_uom_id', Number(e.target.value))}>
                                {uoms.map((u) => (
                                    <option key={u.id} value={u.id}>
                                        {u.code} — {u.name}
                                    </option>
                                ))}
                            </Select>
                        </div>
                        <div className="flex flex-col gap-1">
                            <Label htmlFor="conv-to">Ke satuan</Label>
                            <Select id="conv-to" value={form.data.to_uom_id} onChange={(e) => form.setData('to_uom_id', Number(e.target.value))}>
                                {uoms.map((u) => (
                                    <option key={u.id} value={u.id}>
                                        {u.code} — {u.name}
                                    </option>
                                ))}
                            </Select>
                        </div>
                        <div className="flex flex-col gap-1">
                            <Label htmlFor="conv-factor">Faktor kali</Label>
                            <Input id="conv-factor" type="number" min="0.0001" step="any" required value={form.data.factor} onChange={(e) => form.setData('factor', e.target.value)} />
                        </div>
                        <Button type="submit" variant="primary" disabled={form.processing}>
                            Simpan konversi
                        </Button>
                    </form>
                </Card>
            )}
            <DataTable
                rows={rows}
                rowKey={(r) => String(r.id)}
                empty="Belum ada aturan konversi satuan."
                columns={[
                    { header: 'Dari', cell: (r) => <span className="code">{r.from_code}</span> },
                    { header: 'Ke', cell: (r) => <span className="code">{r.to_code}</span> },
                    { header: 'Faktor', align: 'right', cell: (r) => `1 ${r.from_code} = ${Number(r.factor)} ${r.to_code}` },
                ]}
            />
        </div>
    );
}
