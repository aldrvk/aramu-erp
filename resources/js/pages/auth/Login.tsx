import { Head, useForm } from '@inertiajs/react';
import { CircleAlert } from 'lucide-react';
import type { FormEvent } from 'react';

import { Avatar, Wordmark } from '@/components/erp/Logo';
import { Button } from '@/components/ui/button';
import { Input, Label } from '@/components/ui/input';
import { cn } from '@/lib/utils';

type DemoAccount = { email: string; label: string; initials: string };
type Props = {
    facts: { products: number; lines: number; documents: number; roles: number };
    demo: { password: string; accounts: DemoAccount[] } | null;
};

export default function Login({ facts, demo }: Props) {
    const form = useForm({ email: '', password: '' });
    const error = form.errors.email ?? form.errors.password;

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/login', { onFinish: () => form.reset('password') });
    };

    const pick = (account: DemoAccount) => {
        form.clearErrors();
        form.setData({ email: account.email, password: demo?.password ?? '' });
    };

    return (
        <div className="flex min-h-screen flex-wrap bg-muka">
            <Head title="Masuk" />

            <section aria-label="Tentang ERP ARAMU" className="flex flex-[1_1_440px] flex-col gap-10 bg-hutan px-6 py-8 text-white sm:px-12 sm:py-10">
                <span className="inline-flex items-center gap-2.5">
                    <Wordmark className="text-[26px]" tagClassName="rounded-full border border-pucuk/40 px-2 py-0.5 text-[11px] text-pucuk" />
                </span>
                <div className="my-auto flex max-w-[520px] flex-col gap-[18px]">
                    <p className="text-xs font-semibold tracking-[0.1em] text-hutan-redup uppercase">PT Kebaikan Alam Indonesia</p>
                    <p className="font-display text-[34px] leading-[1.12] font-bold tracking-[-0.01em] text-balance sm:text-[42px]">
                        Dari bahan baku sampai faktur, dalam satu catatan.
                    </p>
                    <div className="mt-2.5 flex flex-wrap gap-7">
                        <Fact value={facts.products} label={`varian produk, ${facts.lines} lini`} />
                        <Fact value={facts.documents} label="jenis dokumen" />
                        <Fact value={facts.roles} label="peran dengan hak akses" />
                    </div>
                </div>
            </section>

            <main className="flex flex-[1_1_480px] justify-center px-6 py-12 sm:px-8 sm:py-14">
                <div className="flex w-full max-w-[400px] flex-col gap-6">
                    <div>
                        <h1 className="text-2xl font-bold tracking-[-0.015em]">Masuk</h1>
                        <p className="mt-1.5 text-redup">Gunakan akun yang diberikan Admin Sistem.</p>
                    </div>

                    <form onSubmit={submit} noValidate className="flex flex-col gap-4">
                        {error && (
                            <div id="login-error" role="alert" className="flex items-start gap-2.5 rounded-lg bg-rosela-bg px-3 py-[11px] text-[13px] font-medium text-rosela">
                                <CircleAlert className="mt-0.5 size-[15px] flex-none" aria-hidden="true" />
                                <span>{error}</span>
                            </div>
                        )}
                        <div className="flex flex-col gap-1.5">
                            <Label htmlFor="email">Email</Label>
                            <Input
                                id="email"
                                type="email"
                                autoComplete="username"
                                placeholder="nama@aramu.test"
                                required
                                autoFocus
                                value={form.data.email}
                                onChange={(e) => form.setData('email', e.target.value)}
                                aria-invalid={form.errors.email ? true : undefined}
                                aria-describedby={error ? 'login-error' : undefined}
                            />
                        </div>
                        <div className="flex flex-col gap-1.5">
                            <Label htmlFor="password">Kata sandi</Label>
                            <Input
                                id="password"
                                type="password"
                                autoComplete="current-password"
                                required
                                value={form.data.password}
                                onChange={(e) => form.setData('password', e.target.value)}
                                aria-invalid={form.errors.password ? true : undefined}
                                aria-describedby={error ? 'login-error' : undefined}
                            />
                        </div>
                        <Button type="submit" variant="primary" size="wide" disabled={form.processing}>
                            {form.processing ? 'Memeriksa akun...' : 'Masuk'}
                        </Button>
                    </form>

                    {demo && demo.accounts.length > 0 && (
                        <div className="flex flex-col gap-2">
                            <h2 className="eyebrow">Akun demo</h2>
                            <ul className="flex flex-col gap-0.5 rounded-[10px] border border-garis p-1.5">
                                {demo.accounts.map((account) => {
                                    const picked = form.data.email === account.email;
                                    return (
                                        <li key={account.email}>
                                            <button
                                                type="button"
                                                onClick={() => pick(account)}
                                                aria-pressed={picked}
                                                className={cn(
                                                    'flex min-h-[44px] w-full items-center gap-3 rounded-lg border px-3 py-[9px] text-left transition-colors duration-150',
                                                    picked ? 'border-hutan-500 bg-pucuk-25' : 'border-transparent hover:bg-kanvas',
                                                )}
                                            >
                                                <Avatar initials={account.initials} className="size-[30px] text-[11.5px]" />
                                                <span className="block min-w-0 flex-1">
                                                    <span className="block text-[13.5px] font-semibold">{account.label}</span>
                                                    <span className="block font-mono text-xs text-redup">{account.email}</span>
                                                </span>
                                            </button>
                                        </li>
                                    );
                                })}
                            </ul>
                        </div>
                    )}
                </div>
            </main>
        </div>
    );
}

function Fact({ value, label }: { value: number; label: string }) {
    return (
        <p>
            <span className="block text-[26px] font-bold text-pucuk tabular-nums">{value}</span>
            <span className="block text-[12.5px] text-hutan-teks">{label}</span>
        </p>
    );
}
