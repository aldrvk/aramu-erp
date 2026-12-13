import { Link, useForm } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';

import { Card, CardTitle } from '@/components/erp/Card';
import { PageHeader } from '@/components/erp/PageHeader';
import { Button } from '@/components/ui/button';
import { FieldError, Input, Label } from '@/components/ui/input';
import { AppLayout } from '@/layouts/AppLayout';
import { qty } from '@/lib/format';

type Line = {
    id: number;
    item: string;
    unit: string;
    remaining: number;
    batch_code: string;
    expiry_date: string;
    qty: string;
};
type Receipt = { number: string; sourceNo: string; posting_date: string; notes: string; lines: Line[] };
type Props = { receipt: Receipt; submitUrl: string; backUrl: string };

export default function GoodsReceiptForm({ receipt, submitUrl, backUrl }: Props) {
    const form = useForm({
        posting_date: receipt.posting_date,
        notes: receipt.notes,
        lines: receipt.lines.map((line) => ({
            id: line.id,
            batch_code: line.batch_code,
            expiry_date: line.expiry_date,
            qty: line.qty,
        })),
    });
    const errors = form.errors as Record<string, string | undefined>;
    const title = `Ubah ${receipt.number}`;
    const lineOf = (id: number) => receipt.lines.find((line) => line.id === id);

    const updateLine = (index: number, patch: Partial<{ batch_code: string; expiry_date: string; qty: string }>) => {
        form.setData(
            'lines',
            form.data.lines.map((line, i) => (i === index ? { ...line, ...patch } : line)),
        );
    };

    const save = (e: FormEvent) => {
        e.preventDefault();
        form.put(submitUrl);
    };

    return (
        <AppLayout title={title} trail={[title]}>
            <form onSubmit={save} className="flex flex-col gap-[18px]">
                <PageHeader
                    eyebrow="Penerimaan Barang"
                    title={title}
                    description={`Dibuat dari ${receipt.sourceNo}. Isi kode bets, tanggal kedaluwarsa, dan qty yang diterima.`}
                />

                <Card>
                    <CardTitle>Rincian</CardTitle>
                    <div className="grid grid-cols-[repeat(auto-fill,minmax(240px,1fr))] gap-4">
                        <Field id="posting_date" label="Tanggal terima" error={errors.posting_date}>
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
                    <CardTitle>Barang diterima</CardTitle>
                    <FieldError id="lines-error" message={errors.lines} />
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[820px] border-collapse text-[14px]">
                            <thead>
                                <tr className="text-left text-[12px] text-redup">
                                    <th className="pb-2 font-semibold">Bahan / kemasan</th>
                                    <th className="w-[130px] pb-2 text-right font-semibold">Sisa PO</th>
                                    <th className="w-[180px] pb-2 font-semibold">Kode bets</th>
                                    <th className="w-[160px] pb-2 font-semibold">Kedaluwarsa</th>
                                    <th className="w-[170px] pb-2 text-right font-semibold">Qty diterima</th>
                                    <th className="w-[52px] pb-2">
                                        <span className="sr-only">Hapus</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {form.data.lines.map((line, i) => {
                                    const info = lineOf(line.id);
                                    const batchError = errors[`lines.${i}.batch_code`];
                                    const expiryError = errors[`lines.${i}.expiry_date`];
                                    const qtyError = errors[`lines.${i}.qty`];

                                    return (
                                        <tr key={line.id} className="border-t border-garis align-top">
                                            <td className="py-2 pr-3 leading-[42px]">{info?.item}</td>
                                            <td className="py-2 pr-3 text-right leading-[42px] tabular-nums">{info ? qty(info.remaining, info.unit) : null}</td>
                                            <td className="py-2 pr-3">
                                                <Input
                                                    aria-label={`Kode bets ${info?.item ?? ''}`}
                                                    maxLength={60}
                                                    required
                                                    className="font-mono text-[12.5px]"
                                                    value={line.batch_code}
                                                    onChange={(e) => updateLine(i, { batch_code: e.target.value })}
                                                    aria-invalid={batchError ? true : undefined}
                                                />
                                                <FieldError id={`lines-${i}-batch_code-error`} message={batchError} />
                                            </td>
                                            <td className="py-2 pr-3">
                                                <Input
                                                    aria-label={`Kedaluwarsa ${info?.item ?? ''}`}
                                                    type="date"
                                                    value={line.expiry_date}
                                                    onChange={(e) => updateLine(i, { expiry_date: e.target.value })}
                                                    aria-invalid={expiryError ? true : undefined}
                                                />
                                                <FieldError id={`lines-${i}-expiry_date-error`} message={expiryError} />
                                            </td>
                                            <td className="py-2 pr-3">
                                                <div className="flex items-center gap-2">
                                                    <Input
                                                        aria-label={`Qty diterima ${info?.item ?? ''}`}
                                                        type="number"
                                                        inputMode="decimal"
                                                        min="0"
                                                        step="any"
                                                        max={info?.remaining}
                                                        required
                                                        className="text-right tabular-nums"
                                                        value={line.qty}
                                                        onChange={(e) => updateLine(i, { qty: e.target.value })}
                                                        aria-invalid={qtyError ? true : undefined}
                                                    />
                                                    <span className="w-9 text-[12.5px] text-redup">{info?.unit}</span>
                                                </div>
                                                <FieldError id={`lines-${i}-qty-error`} message={qtyError} />
                                            </td>
                                            <td className="py-2">
                                                <Button
                                                    type="button"
                                                    size="icon"
                                                    aria-label={`Jangan terima ${info?.item ?? ''} kali ini`}
                                                    title="Jangan terima kali ini"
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
