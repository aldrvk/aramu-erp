import { useForm } from '@inertiajs/react';
import { useState } from 'react';

import { Card, CardTitle } from '@/components/erp/Card';
import { DataTable } from '@/components/erp/DataTable';
import { PageHeader } from '@/components/erp/PageHeader';
import { Segmented } from '@/components/erp/Segmented';
import { Button } from '@/components/ui/button';
import { Input, Label, Select } from '@/components/ui/input';
import { AppLayout } from '@/layouts/AppLayout';
import { date, rupiah } from '@/lib/format';

type InvLine = { item_id: number; name: string; qty: number; rate: number };
type InvOption = { id: number; number: string; party: string; lines: InvLine[] };
type BatchOption = { id: number; code: string; item_id: number };
type WarehouseOption = { id: number; name: string };
type ReturnRow = { id: number; number: string; posting_date: string; party: string; total: string | number; reason: string | null };

export default function Returns({
    canSalesReturn,
    canPurchaseReturn,
    salesInvoices,
    purchaseInvoices,
    batches,
    warehouses,
    salesReturns,
    purchaseReturns,
}: {
    canSalesReturn: boolean;
    canPurchaseReturn: boolean;
    salesInvoices: InvOption[];
    purchaseInvoices: InvOption[];
    batches: BatchOption[];
    warehouses: WarehouseOption[];
    salesReturns: ReturnRow[];
    purchaseReturns: ReturnRow[];
}) {
    const [tab, setTab] = useState<'sales' | 'purchase'>('sales');
    const sInv = salesInvoices[0];
    const pInv = purchaseInvoices[0];

    const sForm = useForm({
        sales_invoice_id: sInv?.id ?? 0,
        item_id: sInv?.lines[0]?.item_id ?? 0,
        batch_id: batches.find((b) => b.item_id === (sInv?.lines[0]?.item_id ?? 0))?.id ?? batches[0]?.id ?? 0,
        warehouse_id: warehouses[0]?.id ?? 0,
        qty: '1',
        reason: '',
    });

    const pForm = useForm({
        purchase_invoice_id: pInv?.id ?? 0,
        item_id: pInv?.lines[0]?.item_id ?? 0,
        batch_id: batches.find((b) => b.item_id === (pInv?.lines[0]?.item_id ?? 0))?.id ?? batches[0]?.id ?? 0,
        warehouse_id: warehouses[0]?.id ?? 0,
        qty: '1',
        reason: '',
    });

    return (
        <AppLayout title="Retur Barang">
            <div className="flex flex-col gap-4">
                <PageHeader eyebrow="Transaksi Koreksi" title="Retur Penjualan & Pembelian" description="Mencatat pengembalian barang sebagian dari faktur/tagihan final tanpa membatalkan dokumen asal." />

                <Segmented
                    label="Pilih jenis retur"
                    value={tab}
                    onChange={setTab}
                    options={[
                        { value: 'sales', label: `Retur Penjualan (${salesReturns.length})` },
                        { value: 'purchase', label: `Retur Pembelian (${purchaseReturns.length})` },
                    ]}
                />

                {tab === 'sales' && (
                    <>
                        {canSalesReturn && salesInvoices.length > 0 && (
                            <Card>
                                <CardTitle>Buat retur penjualan</CardTitle>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        sForm.post('/returns/sales');
                                    }}
                                    className="grid grid-cols-[repeat(auto-fill,minmax(180px,1fr))] items-end gap-3"
                                >
                                    <div className="flex flex-col gap-1">
                                        <Label htmlFor="sr-inv">Faktur Penjualan</Label>
                                        <Select
                                            id="sr-inv"
                                            value={sForm.data.sales_invoice_id}
                                            onChange={(e) => {
                                                const inv = salesInvoices.find((i) => i.id === Number(e.target.value));
                                                const itemId = inv?.lines[0]?.item_id ?? 0;
                                                sForm.setData({
                                                    ...sForm.data,
                                                    sales_invoice_id: Number(e.target.value),
                                                    item_id: itemId,
                                                    batch_id: batches.find((b) => b.item_id === itemId)?.id ?? sForm.data.batch_id,
                                                });
                                            }}
                                        >
                                            {salesInvoices.map((i) => (
                                                <option key={i.id} value={i.id}>
                                                    {i.number} — {i.party}
                                                </option>
                                            ))}
                                        </Select>
                                    </div>
                                    <div className="flex flex-col gap-1">
                                        <Label htmlFor="sr-batch">Bets</Label>
                                        <Select id="sr-batch" value={sForm.data.batch_id} onChange={(e) => sForm.setData('batch_id', Number(e.target.value))}>
                                            {batches
                                                .filter((b) => b.item_id === sForm.data.item_id)
                                                .map((b) => (
                                                    <option key={b.id} value={b.id}>
                                                        {b.code}
                                                    </option>
                                                ))}
                                        </Select>
                                    </div>
                                    <div className="flex flex-col gap-1">
                                        <Label htmlFor="sr-wh">Gudang tujuan</Label>
                                        <Select id="sr-wh" value={sForm.data.warehouse_id} onChange={(e) => sForm.setData('warehouse_id', Number(e.target.value))}>
                                            {warehouses.map((w) => (
                                                <option key={w.id} value={w.id}>
                                                    {w.name}
                                                </option>
                                            ))}
                                        </Select>
                                    </div>
                                    <div className="flex flex-col gap-1">
                                        <Label htmlFor="sr-qty">Qty retur</Label>
                                        <Input id="sr-qty" type="number" min="0.01" step="any" required value={sForm.data.qty} onChange={(e) => sForm.setData('qty', e.target.value)} />
                                    </div>
                                    <div className="flex flex-col gap-1">
                                        <Label htmlFor="sr-reason">Alasan</Label>
                                        <Input id="sr-reason" value={sForm.data.reason} onChange={(e) => sForm.setData('reason', e.target.value)} />
                                    </div>
                                    <Button type="submit" variant="primary" disabled={sForm.processing}>
                                        Catat retur
                                    </Button>
                                </form>
                            </Card>
                        )}
                        <DataTable
                            rows={salesReturns}
                            rowKey={(r) => r.number}
                            empty="Belum ada retur penjualan."
                            columns={[
                                { header: 'Nomor', cell: (r) => <span className="code">{r.number}</span> },
                                { header: 'Tanggal', cell: (r) => date(r.posting_date) },
                                { header: 'Pelanggan', cell: (r) => r.party },
                                { header: 'Alasan', cell: (r) => r.reason ?? '-' },
                                { header: 'Total', align: 'right', cell: (r) => rupiah(Number(r.total)) },
                            ]}
                        />
                    </>
                )}

                {tab === 'purchase' && (
                    <>
                        {canPurchaseReturn && purchaseInvoices.length > 0 && (
                            <Card>
                                <CardTitle>Buat retur pembelian</CardTitle>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        pForm.post('/returns/purchase');
                                    }}
                                    className="grid grid-cols-[repeat(auto-fill,minmax(180px,1fr))] items-end gap-3"
                                >
                                    <div className="flex flex-col gap-1">
                                        <Label htmlFor="pr-inv">Tagihan Pemasok</Label>
                                        <Select
                                            id="pr-inv"
                                            value={pForm.data.purchase_invoice_id}
                                            onChange={(e) => {
                                                const inv = purchaseInvoices.find((i) => i.id === Number(e.target.value));
                                                const itemId = inv?.lines[0]?.item_id ?? 0;
                                                pForm.setData({
                                                    ...pForm.data,
                                                    purchase_invoice_id: Number(e.target.value),
                                                    item_id: itemId,
                                                    batch_id: batches.find((b) => b.item_id === itemId)?.id ?? pForm.data.batch_id,
                                                });
                                            }}
                                        >
                                            {purchaseInvoices.map((i) => (
                                                <option key={i.id} value={i.id}>
                                                    {i.number} — {i.party}
                                                </option>
                                            ))}
                                        </Select>
                                    </div>
                                    <div className="flex flex-col gap-1">
                                        <Label htmlFor="pr-batch">Bets</Label>
                                        <Select id="pr-batch" value={pForm.data.batch_id} onChange={(e) => pForm.setData('batch_id', Number(e.target.value))}>
                                            {batches
                                                .filter((b) => b.item_id === pForm.data.item_id)
                                                .map((b) => (
                                                    <option key={b.id} value={b.id}>
                                                        {b.code}
                                                    </option>
                                                ))}
                                        </Select>
                                    </div>
                                    <div className="flex flex-col gap-1">
                                        <Label htmlFor="pr-wh">Gudang asal</Label>
                                        <Select id="pr-wh" value={pForm.data.warehouse_id} onChange={(e) => pForm.setData('warehouse_id', Number(e.target.value))}>
                                            {warehouses.map((w) => (
                                                <option key={w.id} value={w.id}>
                                                    {w.name}
                                                </option>
                                            ))}
                                        </Select>
                                    </div>
                                    <div className="flex flex-col gap-1">
                                        <Label htmlFor="pr-qty">Qty retur</Label>
                                        <Input id="pr-qty" type="number" min="0.01" step="any" required value={pForm.data.qty} onChange={(e) => pForm.setData('qty', e.target.value)} />
                                    </div>
                                    <div className="flex flex-col gap-1">
                                        <Label htmlFor="pr-reason">Alasan</Label>
                                        <Input id="pr-reason" value={pForm.data.reason} onChange={(e) => pForm.setData('reason', e.target.value)} />
                                    </div>
                                    <Button type="submit" variant="primary" disabled={pForm.processing}>
                                        Catat retur
                                    </Button>
                                </form>
                            </Card>
                        )}
                        <DataTable
                            rows={purchaseReturns}
                            rowKey={(r) => r.number}
                            empty="Belum ada retur pembelian."
                            columns={[
                                { header: 'Nomor', cell: (r) => <span className="code">{r.number}</span> },
                                { header: 'Tanggal', cell: (r) => date(r.posting_date) },
                                { header: 'Pemasok', cell: (r) => r.party },
                                { header: 'Alasan', cell: (r) => r.reason ?? '-' },
                                { header: 'Total', align: 'right', cell: (r) => rupiah(Number(r.total)) },
                            ]}
                        />
                    </>
                )}
            </div>
        </AppLayout>
    );
}
