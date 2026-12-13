import { Link, useForm } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';

import { Card, CardTitle } from '@/components/erp/Card';
import { PageHeader } from '@/components/erp/PageHeader';
import { Button } from '@/components/ui/button';
import { FieldError, Input, Label, Select } from '@/components/ui/input';
import { AppLayout } from '@/layouts/AppLayout';
import { rupiah } from '@/lib/format';

type Payment = {
    number: string;
    sourceNo: string;
    outstanding: number;
    posting_date: string;
    account_id: number;
    amount: string;
    reference: string;
    notes: string;
};
type Account = { id: number; code: string; name: string };
type Props = { payment: Payment; accounts: Account[]; submitUrl: string; backUrl: string };

export default function SupplierPaymentForm({ payment, accounts, submitUrl, backUrl }: Props) {
    const form = useForm({
        posting_date: payment.posting_date,
        account_id: payment.account_id,
        amount: payment.amount,
        reference: payment.reference,
        notes: payment.notes,
    });
    const { errors } = form;
    const title = `Ubah ${payment.number}`;

    const save = (e: FormEvent) => {
        e.preventDefault();
        form.put(submitUrl);
    };

    return (
        <AppLayout title={title} trail={[title]}>
            <form onSubmit={save} className="flex flex-col gap-[18px]">
                <PageHeader
                    eyebrow="Pembayaran Pemasok"
                    title={title}
                    description={`Pelunasan ${payment.sourceNo}. Sisa tagihan yang bisa dibayar di draf ini ${rupiah(payment.outstanding)}.`}
                />

                <Card>
                    <CardTitle>Rincian</CardTitle>
                    <div className="grid grid-cols-[repeat(auto-fill,minmax(240px,1fr))] gap-4">
                        <Field id="posting_date" label="Tanggal bayar" error={errors.posting_date}>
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
                        <Field id="account_id" label="Dibayar dari" error={errors.account_id}>
                            <Select
                                id="account_id"
                                required
                                value={form.data.account_id}
                                onChange={(e) => form.setData('account_id', Number(e.target.value))}
                                aria-invalid={errors.account_id ? true : undefined}
                                aria-describedby={errors.account_id ? 'account_id-error' : undefined}
                            >
                                {accounts.map((account) => (
                                    <option key={account.id} value={account.id}>
                                        {account.code} {account.name}
                                    </option>
                                ))}
                            </Select>
                        </Field>
                        <Field id="amount" label="Nilai dibayar (Rp)" error={errors.amount}>
                            <Input
                                id="amount"
                                type="number"
                                inputMode="decimal"
                                min="0.01"
                                max={payment.outstanding}
                                step="0.01"
                                required
                                value={form.data.amount}
                                onChange={(e) => form.setData('amount', e.target.value)}
                                aria-invalid={errors.amount ? true : undefined}
                                aria-describedby={errors.amount ? 'amount-error' : undefined}
                            />
                        </Field>
                        <Field id="reference" label="Nomor referensi (opsional)" error={errors.reference}>
                            <Input
                                id="reference"
                                maxLength={60}
                                placeholder="Nomor transfer atau giro"
                                value={form.data.reference}
                                onChange={(e) => form.setData('reference', e.target.value)}
                            />
                        </Field>
                        <Field id="notes" label="Catatan (opsional)" error={errors.notes}>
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
