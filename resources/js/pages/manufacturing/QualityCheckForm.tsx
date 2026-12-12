import { Link, useForm } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';

import { Card, CardTitle } from '@/components/erp/Card';
import { PageHeader } from '@/components/erp/PageHeader';
import { Button } from '@/components/ui/button';
import { FieldError, Input, Label, Select } from '@/components/ui/input';
import { AppLayout } from '@/layouts/AppLayout';

type Check = { number: string; sourceNo: string; product: string; batchCode: string; posting_date: string; result: string; notes: string };
type Props = { check: Check; submitUrl: string; backUrl: string };

export default function QualityCheckForm({ check, submitUrl, backUrl }: Props) {
    const form = useForm({ posting_date: check.posting_date, result: check.result, notes: check.notes });
    const title = `Ubah ${check.number}`;

    const save = (e: FormEvent) => {
        e.preventDefault();
        form.put(submitUrl);
    };

    return (
        <AppLayout title={title} trail={[title]}>
            <form onSubmit={save} className="flex flex-col gap-[18px]">
                <PageHeader
                    eyebrow="Pemeriksaan QC"
                    title={title}
                    description={`Pemeriksaan bets ${check.batchCode} (${check.product}) dari ${check.sourceNo}.`}
                />

                <Card>
                    <CardTitle>Hasil pemeriksaan</CardTitle>
                    <div className="grid grid-cols-[repeat(auto-fill,minmax(240px,1fr))] gap-4">
                        <Field id="posting_date" label="Tanggal pemeriksaan" error={form.errors.posting_date}>
                            <Input id="posting_date" type="date" required value={form.data.posting_date} onChange={(e) => form.setData('posting_date', e.target.value)} />
                        </Field>
                        <Field id="result" label="Hasil QC" error={form.errors.result}>
                            <Select id="result" required value={form.data.result} onChange={(e) => form.setData('result', e.target.value)}>
                                <option value="passed">Lolos (lepas dari karantina)</option>
                                <option value="failed">Gagal (tolak bets)</option>
                            </Select>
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
