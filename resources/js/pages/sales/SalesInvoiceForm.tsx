import { Link, useForm } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';

import { Card, CardTitle } from '@/components/erp/Card';
import { PageHeader } from '@/components/erp/PageHeader';
import { Button } from '@/components/ui/button';
import { FieldError, Input, Label } from '@/components/ui/input';
import { AppLayout } from '@/layouts/AppLayout';
import { rupiah } from '@/lib/format';

type Invoice = { number: string; sourceNo: string; posting_date: string; notes: string; total: number };
type Props = { invoice: Invoice; submitUrl: string; backUrl: string };

export default function SalesInvoiceForm({ invoice, submitUrl, backUrl }: Props) {
    const form = useForm({ posting_date: invoice.posting_date, notes: invoice.notes });
    const title = `Ubah ${invoice.number}`;

    const save = (e: FormEvent) => {
        e.preventDefault();
        form.put(submitUrl);
    };

    return (
        <AppLayout title={title} trail={[title]}>
            <form onSubmit={save} className="flex flex-col gap-[18px]">
                <PageHeader
                    eyebrow="Faktur Penjualan"
                    title={title}
                    description={`Dibuat dari ${invoice.sourceNo} dengan total ${rupiah(invoice.total)}. Barang dan harga mengikuti dokumen sumber; koreksi harga dilakukan lewat revisi Sales Order.`}
                />

                <Card>
                    <CardTitle>Rincian</CardTitle>
                    <div className="grid grid-cols-[repeat(auto-fill,minmax(240px,1fr))] gap-4">
                        <Field id="posting_date" label="Tanggal faktur" error={form.errors.posting_date}>
                            <Input
                                id="posting_date"
                                type="date"
                                required
                                value={form.data.posting_date}
                                onChange={(e) => form.setData('posting_date', e.target.value)}
                                aria-invalid={form.errors.posting_date ? true : undefined}
                                aria-describedby={form.errors.posting_date ? 'posting_date-error' : undefined}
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
