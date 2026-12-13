import { Link, useForm } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';

import { Card, CardTitle } from '@/components/erp/Card';
import { PageHeader } from '@/components/erp/PageHeader';
import { Button } from '@/components/ui/button';
import { FieldError, Input, Label, Select } from '@/components/ui/input';
import { AppLayout } from '@/layouts/AppLayout';

type Option = { id: number; code: string; name: string; unit: string };
type Order = { number: string; item_id: number; bomNo: string; posting_date: string; qty: string; notes: string };
type Props = { order: Order | null; products: Option[]; today: string; submitUrl: string; backUrl: string };

export default function WorkOrderForm({ order, products, today, submitUrl, backUrl }: Props) {
    const form = useForm({
        item_id: order?.item_id ?? (products[0]?.id ?? ''),
        posting_date: order?.posting_date ?? today,
        qty: order?.qty ?? '100',
        notes: order?.notes ?? '',
    });
    const title = order ? `Ubah ${order.number}` : 'Buat Perintah Produksi';

    const save = (e: FormEvent) => {
        e.preventDefault();
        if (order) {
            form.put(submitUrl);
        } else {
            form.post(submitUrl);
        }
    };

    return (
        <AppLayout title={title} trail={[title]}>
            <form onSubmit={save} className="flex flex-col gap-[18px]">
                <PageHeader
                    eyebrow="Perintah Produksi"
                    title={title}
                    description={order ? `Memakai BoM ${order.bomNo}.` : 'Otomatis memakai BoM berstatus Final terbaru untuk produk yang dipilih.'}
                />

                <Card>
                    <CardTitle>Rencana produksi</CardTitle>
                    <div className="grid grid-cols-[repeat(auto-fill,minmax(240px,1fr))] gap-4">
                        {!order && (
                            <Field id="item_id" label="Produk jadi" error={form.errors.item_id}>
                                <Select id="item_id" required value={form.data.item_id} onChange={(e) => form.setData('item_id', Number(e.target.value))}>
                                    {products.map((p) => (
                                        <option key={p.id} value={p.id}>
                                            {p.code} — {p.name}
                                        </option>
                                    ))}
                                </Select>
                            </Field>
                        )}
                        <Field id="posting_date" label="Tanggal rencana" error={form.errors.posting_date}>
                            <Input id="posting_date" type="date" required value={form.data.posting_date} onChange={(e) => form.setData('posting_date', e.target.value)} />
                        </Field>
                        <Field id="qty" label="Qty rencana" error={form.errors.qty}>
                            <Input
                                id="qty"
                                type="number"
                                inputMode="decimal"
                                min="0.01"
                                step="any"
                                required
                                className="tabular-nums"
                                value={form.data.qty}
                                onChange={(e) => form.setData('qty', e.target.value)}
                            />
                        </Field>
                        <Field id="notes" label="Catatan (opsional)" error={form.errors.notes}>
                            <Input id="notes" maxLength={255} value={form.data.notes} onChange={(e) => form.setData('notes', e.target.value)} />
                        </Field>
                    </div>
                </Card>

                <div className="flex flex-wrap items-center gap-3">
                    <Button type="submit" variant="primary" disabled={form.processing}>
                        {form.processing ? 'Menyimpan...' : 'Simpan draf'}
                    </Button>
                    <Button variant="default" asChild>
                        <Link href={backUrl}>Batal</Link>
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}

function Field({ id, label, error, children }: { id: string; label: string; error?: string; children: ReactNode }) {
    return (
        <div className="flex flex-col gap-1.5">
            <Label htmlFor={id}>{label}</Label>
            {children}
            <FieldError id={`${id}-error`} message={error} />
        </div>
    );
}
