import { Link, useForm } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';

import { Card, CardTitle } from '@/components/erp/Card';
import { PageHeader } from '@/components/erp/PageHeader';
import { Button } from '@/components/ui/button';
import { FieldError, Input, Label, Select } from '@/components/ui/input';
import { AppLayout } from '@/layouts/AppLayout';

type Option = { id: number; code: string; name: string; unit: string };
type Line = { item_id: number | ''; qty: string };
type BomData = { number: string; item_id: number; output_qty: string; posting_date: string; notes: string; lines: { item_id: number; qty: string }[] };
type Props = { bom: BomData | null; products: Option[]; components: Option[]; today: string; submitUrl: string; backUrl: string };

export default function BomForm({ bom, products, components, today, submitUrl, backUrl }: Props) {
    const form = useForm({
        item_id: bom?.item_id ?? (products[0]?.id ?? ''),
        output_qty: bom?.output_qty ?? '100',
        posting_date: bom?.posting_date ?? today,
        notes: bom?.notes ?? '',
        lines: (bom?.lines ?? [{ item_id: components[0]?.id ?? '', qty: '1' }]) as Line[],
    });
    const errors = form.errors as Record<string, string | undefined>;
    const title = bom ? `Ubah ${bom.number}` : 'Buat BoM';

    const save = (e: FormEvent) => {
        e.preventDefault();
        if (bom) {
            form.put(submitUrl);
        } else {
            form.post(submitUrl);
        }
    };

    const updateLine = (index: number, patch: Partial<Line>) => {
        form.setData(
            'lines',
            form.data.lines.map((line, i) => (i === index ? { ...line, ...patch } : line)),
        );
    };

    return (
        <AppLayout title={title} trail={[title]}>
            <form onSubmit={save} className="flex flex-col gap-[18px]">
                <PageHeader eyebrow="BoM (Resep Produksi)" title={title} description="Tentukan produk jadi dan daftar bahan serta kemasan untuk satu batch produksi." />

                <Card>
                    <CardTitle>Rincian resep</CardTitle>
                    <div className="grid grid-cols-[repeat(auto-fill,minmax(240px,1fr))] gap-4">
                        <Field id="item_id" label="Produk jadi" error={errors.item_id}>
                            <Select id="item_id" required value={form.data.item_id} onChange={(e) => form.setData('item_id', Number(e.target.value))}>
                                {products.map((p) => (
                                    <option key={p.id} value={p.id}>
                                        {p.code} — {p.name}
                                    </option>
                                ))}
                            </Select>
                        </Field>
                        <Field id="output_qty" label="Hasil per batch" error={errors.output_qty}>
                            <Input
                                id="output_qty"
                                type="number"
                                inputMode="decimal"
                                min="0.01"
                                step="any"
                                required
                                className="tabular-nums"
                                value={form.data.output_qty}
                                onChange={(e) => form.setData('output_qty', e.target.value)}
                            />
                        </Field>
                        <Field id="posting_date" label="Tanggal" error={errors.posting_date}>
                            <Input id="posting_date" type="date" required value={form.data.posting_date} onChange={(e) => form.setData('posting_date', e.target.value)} />
                        </Field>
                        <Field id="notes" label="Catatan (opsional)" error={errors.notes}>
                            <Input id="notes" maxLength={255} value={form.data.notes} onChange={(e) => form.setData('notes', e.target.value)} />
                        </Field>
                    </div>
                </Card>

                <Card>
                    <div className="mb-3 flex items-center justify-between gap-2">
                        <CardTitle>Komponen bahan dan kemasan</CardTitle>
                        <Button type="button" onClick={() => form.setData('lines', [...form.data.lines, { item_id: components[0]?.id ?? '', qty: '1' }])}>
                            <Plus className="size-4" aria-hidden="true" /> Tambah baris
                        </Button>
                    </div>
                    <FieldError id="lines-error" message={errors.lines} />
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[520px] border-collapse text-[14px]">
                            <thead>
                                <tr className="text-left text-[12px] text-redup">
                                    <th className="pb-2 font-semibold">Bahan / kemasan</th>
                                    <th className="w-[180px] pb-2 text-right font-semibold">Qty per batch</th>
                                    <th className="w-[52px] pb-2">
                                        <span className="sr-only">Hapus</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {form.data.lines.map((line, i) => {
                                    const comp = components.find((c) => c.id === Number(line.item_id));
                                    return (
                                        <tr key={i} className="border-t border-garis align-top">
                                            <td className="py-2 pr-3">
                                                <Select
                                                    aria-label={`Bahan baris ${i + 1}`}
                                                    required
                                                    value={line.item_id}
                                                    onChange={(e) => updateLine(i, { item_id: Number(e.target.value) })}
                                                >
                                                    {components.map((c) => (
                                                        <option key={c.id} value={c.id}>
                                                            {c.code} — {c.name}
                                                        </option>
                                                    ))}
                                                </Select>
                                                <FieldError id={`lines-${i}-item_id-error`} message={errors[`lines.${i}.item_id`]} />
                                            </td>
                                            <td className="py-2 pr-3">
                                                <div className="flex items-center gap-2">
                                                    <Input
                                                        aria-label={`Qty baris ${i + 1}`}
                                                        type="number"
                                                        inputMode="decimal"
                                                        min="0.0001"
                                                        step="any"
                                                        required
                                                        className="text-right tabular-nums"
                                                        value={line.qty}
                                                        onChange={(e) => updateLine(i, { qty: e.target.value })}
                                                    />
                                                    <span className="w-10 text-[12.5px] text-redup">{comp?.unit}</span>
                                                </div>
                                                <FieldError id={`lines-${i}-qty-error`} message={errors[`lines.${i}.qty`]} />
                                            </td>
                                            <td className="py-2">
                                                <Button
                                                    type="button"
                                                    size="icon"
                                                    aria-label={`Hapus baris ${i + 1}`}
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
                        </table>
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
