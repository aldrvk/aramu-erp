import { Link, useForm } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';

import { Card, CardTitle } from '@/components/erp/Card';
import { PageHeader } from '@/components/erp/PageHeader';
import { Button } from '@/components/ui/button';
import { FieldError, Input, Label } from '@/components/ui/input';
import { AppLayout } from '@/layouts/AppLayout';
import { qty } from '@/lib/format';

type Line = { id: number; item: string; unit: string; remaining: number; qty: string };
type Note = { number: string; sourceNo: string; posting_date: string; notes: string; lines: Line[] };
type Props = { note: Note; submitUrl: string; backUrl: string };

export default function DeliveryNoteForm({ note, submitUrl, backUrl }: Props) {
    const form = useForm({
        posting_date: note.posting_date,
        notes: note.notes,
        lines: note.lines.map((line) => ({ id: line.id, qty: line.qty })),
    });
    const errors = form.errors as Record<string, string | undefined>;
    const title = `Ubah ${note.number}`;
    const lineOf = (id: number) => note.lines.find((line) => line.id === id);

    const save = (e: FormEvent) => {
        e.preventDefault();
        form.put(submitUrl);
    };

    return (
        <AppLayout title={title} trail={[title]}>
            <form onSubmit={save} className="flex flex-col gap-[18px]">
                <PageHeader
                    eyebrow="Surat Jalan"
                    title={title}
                    description={`Dibuat dari ${note.sourceNo}. Kurangi qty atau hapus baris untuk pengiriman sebagian. Bets dipilih otomatis dengan FEFO saat difinalkan.`}
                />

                <Card>
                    <CardTitle>Rincian</CardTitle>
                    <div className="grid grid-cols-[repeat(auto-fill,minmax(240px,1fr))] gap-4">
                        <Field id="posting_date" label="Tanggal kirim" error={errors.posting_date}>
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
                    <CardTitle>Barang dikirim</CardTitle>
                    <FieldError id="lines-error" message={errors.lines} />
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[620px] border-collapse text-[14px]">
                            <thead>
                                <tr className="text-left text-[12px] text-redup">
                                    <th className="pb-2 font-semibold">Barang jadi</th>
                                    <th className="w-[150px] pb-2 text-right font-semibold">Sisa SO</th>
                                    <th className="w-[180px] pb-2 text-right font-semibold">Qty dikirim</th>
                                    <th className="w-[52px] pb-2">
                                        <span className="sr-only">Hapus</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {form.data.lines.map((line, i) => {
                                    const info = lineOf(line.id);
                                    const error = errors[`lines.${i}.qty`];
                                    return (
                                        <tr key={line.id} className="border-t border-garis align-top">
                                            <td className="py-2 pr-3 leading-[42px]">{info?.item}</td>
                                            <td className="py-2 pr-3 text-right leading-[42px] tabular-nums">{info ? qty(info.remaining, info.unit) : null}</td>
                                            <td className="py-2 pr-3">
                                                <div className="flex items-center gap-2">
                                                    <Input
                                                        aria-label={`Qty dikirim ${info?.item ?? ''}`}
                                                        type="number"
                                                        inputMode="decimal"
                                                        min="0"
                                                        step="any"
                                                        max={info?.remaining}
                                                        required
                                                        className="text-right tabular-nums"
                                                        value={line.qty}
                                                        onChange={(e) =>
                                                            form.setData(
                                                                'lines',
                                                                form.data.lines.map((l, j) => (j === i ? { ...l, qty: e.target.value } : l)),
                                                            )
                                                        }
                                                        aria-invalid={error ? true : undefined}
                                                    />
                                                    <span className="w-9 text-[12.5px] text-redup">{info?.unit}</span>
                                                </div>
                                                <FieldError id={`lines-${i}-qty-error`} message={error} />
                                            </td>
                                            <td className="py-2">
                                                <Button
                                                    type="button"
                                                    size="icon"
                                                    aria-label={`Jangan kirim ${info?.item ?? ''} kali ini`}
                                                    title="Jangan kirim kali ini"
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
