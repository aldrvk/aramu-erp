import { Link, useForm } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';

import { Card, CardTitle } from '@/components/erp/Card';
import { PageHeader } from '@/components/erp/PageHeader';
import { Button } from '@/components/ui/button';
import { FieldError, Input, Label, Select } from '@/components/ui/input';
import { AppLayout } from '@/layouts/AppLayout';
import { rupiah } from '@/lib/format';

type Line = { item_id: number | ''; qty: string; rate: string };
type Order = { number: string; customer_id: number; posting_date: string; notes: string; lines: Line[] };
type Option = { id: number; name: string };
type ItemOption = Option & { code: string; unit: string; price: string | null };

type Props = {
    order: Order | null;
    submitUrl: string;
    backUrl: string;
    today: string;
    customers: Option[];
    items: ItemOption[];
};

const EMPTY_LINE: Line = { item_id: '', qty: '', rate: '' };

export default function SalesOrderForm({ order, submitUrl, backUrl, today, customers, items }: Props) {
    const form = useForm({
        customer_id: order?.customer_id ?? ('' as number | ''),
        posting_date: order?.posting_date ?? today,
        notes: order?.notes ?? '',
        lines: order?.lines ?? [EMPTY_LINE],
    });
    const errors = form.errors as Record<string, string | undefined>;
    const title = order ? `Ubah ${order.number}` : 'Sales Order baru';

    const setLine = (index: number, patch: Partial<Line>) =>
        form.setData(
            'lines',
            form.data.lines.map((line, i) => (i === index ? { ...line, ...patch } : line)),
        );

    const pickItem = (index: number, id: number | '') => {
        const price = items.find((item) => item.id === id)?.price;
        const line = form.data.lines[index];
        setLine(index, { item_id: id, rate: line.rate === '' && price ? String(Number(price)) : line.rate });
    };

    // Hanya pratinjau. Jumlah yang tersimpan dihitung ulang server dengan bcmath.
    const subtotal = form.data.lines.reduce((sum, line) => sum + (Number(line.qty) || 0) * (Number(line.rate) || 0), 0);

    const save = (e: FormEvent) => {
        e.preventDefault();
        if (order) form.put(submitUrl);
        else form.post(submitUrl);
    };

    return (
        <AppLayout title={title} trail={[title]}>
            <form onSubmit={save} className="flex flex-col gap-[18px]">
                <PageHeader
                    eyebrow="Sales Order"
                    title={title}
                    description="Draf bisa diubah sampai difinalkan. Sales Order tidak menulis jurnal maupun stok."
                />

                <Card>
                    <CardTitle>Rincian</CardTitle>
                    <div className="grid grid-cols-[repeat(auto-fill,minmax(240px,1fr))] gap-4">
                        <Field id="customer_id" label="Pelanggan" error={errors.customer_id}>
                            <Select
                                id="customer_id"
                                required
                                value={form.data.customer_id}
                                onChange={(e) => form.setData('customer_id', e.target.value === '' ? '' : Number(e.target.value))}
                                aria-invalid={errors.customer_id ? true : undefined}
                                aria-describedby={errors.customer_id ? 'customer_id-error' : undefined}
                            >
                                <option value="">Pilih pelanggan</option>
                                {customers.map((c) => (
                                    <option key={c.id} value={c.id}>
                                        {c.name}
                                    </option>
                                ))}
                            </Select>
                        </Field>
                        <Field id="posting_date" label="Tanggal posting" error={errors.posting_date}>
                            <Input
                                id="posting_date"
                                type="date"
                                required
                                value={form.data.posting_date}
                                onChange={(e) => form.setData('posting_date', e.target.value)}
                                aria-invalid={errors.posting_date ? true : undefined}
                                aria-describedby={errors.posting_date ? 'posting_date-error' : undefined}
                            />
                        </Field>
                        <Field id="notes" label="Catatan (opsional)" error={errors.notes}>
                            <Input id="notes" maxLength={255} value={form.data.notes} onChange={(e) => form.setData('notes', e.target.value)} />
                        </Field>
                    </div>
                </Card>

                <Card>
                    <CardTitle>Barang</CardTitle>
                    <FieldError id="lines-error" message={errors.lines} />
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[720px] border-collapse text-[14px]">
                            <thead>
                                <tr className="text-left text-[12px] font-semibold text-redup">
                                    <th className="pb-2 font-semibold">Barang jadi</th>
                                    <th className="w-[140px] pb-2 text-right font-semibold">Qty</th>
                                    <th className="w-[160px] pb-2 text-right font-semibold">Harga (Rp)</th>
                                    <th className="w-[150px] pb-2 text-right font-semibold">Jumlah</th>
                                    <th className="w-[52px] pb-2">
                                        <span className="sr-only">Hapus</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {form.data.lines.map((line, i) => {
                                    const item = items.find((it) => it.id === line.item_id);
                                    const error = (field: string) => errors[`lines.${i}.${field}`];
                                    return (
                                        <tr key={i} className="border-t border-garis align-top">
                                            <td className="py-2 pr-3">
                                                <Select
                                                    aria-label={`Barang baris ${i + 1}`}
                                                    required
                                                    value={line.item_id}
                                                    onChange={(e) => pickItem(i, e.target.value === '' ? '' : Number(e.target.value))}
                                                    aria-invalid={error('item_id') ? true : undefined}
                                                >
                                                    <option value="">Pilih barang jadi</option>
                                                    {items.map((it) => (
                                                        <option key={it.id} value={it.id}>
                                                            {it.code} · {it.name}
                                                        </option>
                                                    ))}
                                                </Select>
                                                <FieldError id={`lines-${i}-item-error`} message={error('item_id')} />
                                            </td>
                                            <td className="py-2 pr-3">
                                                <div className="flex items-center gap-2">
                                                    <Input
                                                        aria-label={`Qty baris ${i + 1}`}
                                                        type="number"
                                                        inputMode="decimal"
                                                        min="0"
                                                        step="any"
                                                        required
                                                        className="text-right tabular-nums"
                                                        value={line.qty}
                                                        onChange={(e) => setLine(i, { qty: e.target.value })}
                                                        aria-invalid={error('qty') ? true : undefined}
                                                    />
                                                    <span className="w-9 text-[12.5px] text-redup">{item?.unit}</span>
                                                </div>
                                                <FieldError id={`lines-${i}-qty-error`} message={error('qty')} />
                                            </td>
                                            <td className="py-2 pr-3">
                                                <Input
                                                    aria-label={`Harga baris ${i + 1}`}
                                                    type="number"
                                                    inputMode="decimal"
                                                    min="0"
                                                    step="any"
                                                    required
                                                    className="text-right tabular-nums"
                                                    value={line.rate}
                                                    onChange={(e) => setLine(i, { rate: e.target.value })}
                                                    aria-invalid={error('rate') ? true : undefined}
                                                />
                                                <FieldError id={`lines-${i}-rate-error`} message={error('rate')} />
                                            </td>
                                            <td className="py-2 pr-3 text-right leading-[42px] tabular-nums">
                                                {rupiah((Number(line.qty) || 0) * (Number(line.rate) || 0))}
                                            </td>
                                            <td className="py-2">
                                                <Button
                                                    type="button"
                                                    size="icon"
                                                    aria-label={`Hapus baris ${i + 1}`}
                                                    title="Hapus baris"
                                                    disabled={form.data.lines.length === 1}
                                                    onClick={() => form.setData('lines', form.data.lines.filter((_, j) => j !== i))}
                                                >
                                                    <Trash2 className="size-4" aria-hidden="true" />
                                                </Button>
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                            <tfoot>
                                <tr className="border-t border-garis">
                                    <td colSpan={3} className="pt-3 text-right font-semibold">
                                        Subtotal (DPP)
                                    </td>
                                    <td className="pt-3 pr-3 text-right font-semibold tabular-nums">{rupiah(subtotal)}</td>
                                    <td />
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <Button type="button" className="mt-3" onClick={() => form.setData('lines', [...form.data.lines, EMPTY_LINE])}>
                        <Plus className="size-4" aria-hidden="true" />
                        Tambah baris
                    </Button>
                    <p className="mt-2 text-[12.5px] text-redup">PPN dihitung saat draf disimpan dan tampil di halaman dokumen.</p>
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
