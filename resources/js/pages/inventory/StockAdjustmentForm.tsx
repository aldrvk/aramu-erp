import { Link, useForm } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';

import { Card, CardTitle } from '@/components/erp/Card';
import { PageHeader } from '@/components/erp/PageHeader';
import { Button } from '@/components/ui/button';
import { FieldError, Input, Label, Select } from '@/components/ui/input';
import { AppLayout } from '@/layouts/AppLayout';

type ItemOption = { id: number; code: string; name: string; unit: string; default_warehouse_id: number };
type WarehouseOption = { id: number; name: string };
type BatchOption = { id: number; code: string; item_id: number; status: string };
type Line = { item_id: number; warehouse_id: number; batch_id: number; direction: string; qty: string; rate: string };
type AdjustmentData = { number: string; posting_date: string; reason: string; lines: Line[] };
type Props = {
    adjustment: AdjustmentData | null;
    items: ItemOption[];
    warehouses: WarehouseOption[];
    batches: BatchOption[];
    today: string;
    submitUrl: string;
    backUrl: string;
};

export default function StockAdjustmentForm({ adjustment, items, warehouses, batches, today, submitUrl, backUrl }: Props) {
    const firstItem = items[0];
    const firstBatch = (itemId: number) => batches.find((b) => b.item_id === itemId)?.id ?? 0;

    const form = useForm({
        posting_date: adjustment?.posting_date ?? today,
        reason: adjustment?.reason ?? '',
        lines: (adjustment?.lines ?? [
            {
                item_id: firstItem?.id ?? 0,
                warehouse_id: firstItem?.default_warehouse_id ?? warehouses[0]?.id ?? 0,
                batch_id: firstBatch(firstItem?.id ?? 0),
                direction: 'out',
                qty: '1',
                rate: '0',
            },
        ]) as Line[],
    });
    const errors = form.errors as Record<string, string | undefined>;
    const title = adjustment ? `Ubah ${adjustment.number}` : 'Buat Penyesuaian Stok';

    const save = (e: FormEvent) => {
        e.preventDefault();
        if (adjustment) {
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
                <PageHeader eyebrow="Penyesuaian Stok" title={title} description="Catat selisih stok lebih atau kurang. Dokumen ini difinalkan oleh Manajer." />

                <Card>
                    <CardTitle>Rincian</CardTitle>
                    <div className="grid grid-cols-[repeat(auto-fill,minmax(240px,1fr))] gap-4">
                        <Field id="posting_date" label="Tanggal penyesuaian" error={errors.posting_date}>
                            <Input id="posting_date" type="date" required value={form.data.posting_date} onChange={(e) => form.setData('posting_date', e.target.value)} />
                        </Field>
                        <Field id="reason" label="Alasan (opsional)" error={errors.reason}>
                            <Input id="reason" maxLength={255} placeholder="Stock opname / rusak / lebih" value={form.data.reason} onChange={(e) => form.setData('reason', e.target.value)} />
                        </Field>
                    </div>
                </Card>

                <Card>
                    <div className="mb-3 flex items-center justify-between gap-2">
                        <CardTitle>Baris penyesuaian</CardTitle>
                        <Button
                            type="button"
                            onClick={() =>
                                form.setData('lines', [
                                    ...form.data.lines,
                                    {
                                        item_id: firstItem?.id ?? 0,
                                        warehouse_id: firstItem?.default_warehouse_id ?? warehouses[0]?.id ?? 0,
                                        batch_id: firstBatch(firstItem?.id ?? 0),
                                        direction: 'out',
                                        qty: '1',
                                        rate: '0',
                                    },
                                ])
                            }
                        >
                            <Plus className="size-4" aria-hidden="true" /> Tambah baris
                        </Button>
                    </div>
                    <FieldError id="lines-error" message={errors.lines} />
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[820px] border-collapse text-[14px]">
                            <thead>
                                <tr className="text-left text-[12px] text-redup">
                                    <th className="pb-2 font-semibold">Item</th>
                                    <th className="w-[150px] pb-2 font-semibold">Gudang</th>
                                    <th className="w-[150px] pb-2 font-semibold">Bets</th>
                                    <th className="w-[115px] pb-2 font-semibold">Arah</th>
                                    <th className="w-[120px] pb-2 text-right font-semibold">Qty</th>
                                    <th className="w-[130px] pb-2 text-right font-semibold">Nilai satuan</th>
                                    <th className="w-[52px] pb-2">
                                        <span className="sr-only">Hapus</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {form.data.lines.map((line, i) => {
                                    const itemBatches = batches.filter((b) => b.item_id === Number(line.item_id));
                                    return (
                                        <tr key={i} className="border-t border-garis align-top">
                                            <td className="py-2 pr-2">
                                                <Select
                                                    aria-label={`Item baris ${i + 1}`}
                                                    required
                                                    value={line.item_id}
                                                    onChange={(e) => {
                                                        const itemId = Number(e.target.value);
                                                        const chosen = items.find((it) => it.id === itemId);
                                                        updateLine(i, {
                                                            item_id: itemId,
                                                            warehouse_id: chosen?.default_warehouse_id ?? line.warehouse_id,
                                                            batch_id: firstBatch(itemId),
                                                        });
                                                    }}
                                                >
                                                    {items.map((it) => (
                                                        <option key={it.id} value={it.id}>
                                                            {it.code} — {it.name}
                                                        </option>
                                                    ))}
                                                </Select>
                                            </td>
                                            <td className="py-2 pr-2">
                                                <Select
                                                    aria-label={`Gudang baris ${i + 1}`}
                                                    required
                                                    value={line.warehouse_id}
                                                    onChange={(e) => updateLine(i, { warehouse_id: Number(e.target.value) })}
                                                >
                                                    {warehouses.map((w) => (
                                                        <option key={w.id} value={w.id}>
                                                            {w.name}
                                                        </option>
                                                    ))}
                                                </Select>
                                            </td>
                                            <td className="py-2 pr-2">
                                                <Select
                                                    aria-label={`Bets baris ${i + 1}`}
                                                    required
                                                    className="font-mono text-[12px]"
                                                    value={line.batch_id}
                                                    onChange={(e) => updateLine(i, { batch_id: Number(e.target.value) })}
                                                >
                                                    {itemBatches.map((b) => (
                                                        <option key={b.id} value={b.id}>
                                                            {b.code}
                                                        </option>
                                                    ))}
                                                </Select>
                                            </td>
                                            <td className="py-2 pr-2">
                                                <Select
                                                    aria-label={`Arah baris ${i + 1}`}
                                                    required
                                                    value={line.direction}
                                                    onChange={(e) => updateLine(i, { direction: e.target.value })}
                                                >
                                                    <option value="out">Kurang</option>
                                                    <option value="in">Lebih</option>
                                                </Select>
                                            </td>
                                            <td className="py-2 pr-2">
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
                                            </td>
                                            <td className="py-2 pr-2">
                                                <Input
                                                    aria-label={`Nilai satuan baris ${i + 1}`}
                                                    type="number"
                                                    inputMode="decimal"
                                                    min="0"
                                                    step="0.01"
                                                    className="text-right tabular-nums"
                                                    value={line.rate}
                                                    onChange={(e) => updateLine(i, { rate: e.target.value })}
                                                />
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
