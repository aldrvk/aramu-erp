import { Link, useForm } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';

import { Card, CardTitle } from '@/components/erp/Card';
import { PageHeader } from '@/components/erp/PageHeader';
import { Button } from '@/components/ui/button';
import { FieldError, Input, Label } from '@/components/ui/input';
import { AppLayout } from '@/layouts/AppLayout';

type Entry = { number: string; sourceNo: string; product: string; posting_date: string; batch_code: string; notes: string };
type Props = { entry: Entry; submitUrl: string; backUrl: string };

export default function ProductionEntryForm({ entry, submitUrl, backUrl }: Props) {
    const form = useForm({ posting_date: entry.posting_date, batch_code: entry.batch_code, notes: entry.notes });
    const title = `Ubah ${entry.number}`;

    const save = (e: FormEvent) => {
        e.preventDefault();
        form.put(submitUrl);
    };

    return (
        <AppLayout title={title} trail={[title]}>
            <form onSubmit={save} className="flex flex-col gap-[18px]">
                <PageHeader
                    eyebrow="Hasil Produksi"
                    title={title}
                    description={`${entry.product} dari ${entry.sourceNo}. Saat difinalkan, bahan keluar FEFO dan bets barang jadi masuk karantina QC.`}
                />

                <Card>
                    <CardTitle>Rincian</CardTitle>
                    <div className="grid grid-cols-[repeat(auto-fill,minmax(240px,1fr))] gap-4">
                        <Field id="posting_date" label="Tanggal produksi" error={form.errors.posting_date}>
                            <Input id="posting_date" type="date" required value={form.data.posting_date} onChange={(e) => form.setData('posting_date', e.target.value)} />
                        </Field>
                        <Field id="batch_code" label="Kode bets barang jadi" error={form.errors.batch_code}>
                            <Input
                                id="batch_code"
                                maxLength={60}
                                required
                                className="font-mono text-[12.5px]"
                                value={form.data.batch_code}
                                onChange={(e) => form.setData('batch_code', e.target.value)}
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
