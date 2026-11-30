import { useForm, usePage } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';

import { Card, CardTitle } from '@/components/erp/Card';
import { PageHeader } from '@/components/erp/PageHeader';
import { Button } from '@/components/ui/button';
import { FieldError, Input, Label } from '@/components/ui/input';
import { AppLayout } from '@/layouts/AppLayout';

export default function Profile() {
    const auth = usePage().props.auth;
    if (!auth) throw new Error('Halaman profil hanya untuk pengguna yang sudah masuk.');
    const { user } = auth;

    const profile = useForm({ name: user.name, email: user.email });
    const password = useForm({ current_password: '', password: '', password_confirmation: '' });

    const saveProfile = (e: FormEvent) => {
        e.preventDefault();
        profile.put('/user/profile-information', { errorBag: 'updateProfileInformation', preserveScroll: true, onSuccess: () => profile.setDefaults() });
    };

    const savePassword = (e: FormEvent) => {
        e.preventDefault();
        password.put('/user/password', {
            errorBag: 'updatePassword',
            preserveScroll: true,
            onSuccess: () => password.reset(),
            onError: () => password.reset('password', 'password_confirmation'),
        });
    };

    return (
        <AppLayout title="Profil">
            <div className="flex flex-col gap-[22px]">
                <PageHeader eyebrow="Akun" title="Profil" description={`Anda masuk sebagai ${user.roleLabel ?? 'akun tanpa peran'}.`} />

                <div className="flex flex-wrap items-start gap-5">
                    <Card className="min-w-0 flex-[1_1_380px]">
                        <CardTitle>Nama dan email</CardTitle>
                        <form onSubmit={saveProfile} className="flex flex-col gap-4">
                            <Field id="name" label="Nama" error={profile.errors.name}>
                                <Input
                                    id="name"
                                    autoComplete="name"
                                    required
                                    value={profile.data.name}
                                    onChange={(e) => profile.setData('name', e.target.value)}
                                    aria-invalid={profile.errors.name ? true : undefined}
                                    aria-describedby={profile.errors.name ? 'name-error' : undefined}
                                />
                            </Field>
                            <Field id="email" label="Email" error={profile.errors.email}>
                                <Input
                                    id="email"
                                    type="email"
                                    autoComplete="email"
                                    required
                                    value={profile.data.email}
                                    onChange={(e) => profile.setData('email', e.target.value)}
                                    aria-invalid={profile.errors.email ? true : undefined}
                                    aria-describedby={profile.errors.email ? 'email-error' : undefined}
                                />
                            </Field>
                            <Button type="submit" variant="primary" className="self-start" disabled={profile.processing || !profile.isDirty}>
                                {profile.processing ? 'Menyimpan...' : 'Simpan profil'}
                            </Button>
                        </form>
                    </Card>

                    <Card className="min-w-0 flex-[1_1_380px]">
                        <CardTitle>Ganti kata sandi</CardTitle>
                        <form onSubmit={savePassword} className="flex flex-col gap-4">
                            <Field id="current_password" label="Kata sandi saat ini" error={password.errors.current_password}>
                                <Input
                                    id="current_password"
                                    type="password"
                                    autoComplete="current-password"
                                    required
                                    value={password.data.current_password}
                                    onChange={(e) => password.setData('current_password', e.target.value)}
                                    aria-invalid={password.errors.current_password ? true : undefined}
                                    aria-describedby={password.errors.current_password ? 'current_password-error' : undefined}
                                />
                            </Field>
                            <Field id="password" label="Kata sandi baru" error={password.errors.password}>
                                <Input
                                    id="password"
                                    type="password"
                                    autoComplete="new-password"
                                    required
                                    value={password.data.password}
                                    onChange={(e) => password.setData('password', e.target.value)}
                                    aria-invalid={password.errors.password ? true : undefined}
                                    aria-describedby={password.errors.password ? 'password-error' : 'password-hint'}
                                />
                                {!password.errors.password && (
                                    <p id="password-hint" className="text-[12.5px] text-redup">
                                        Paling sedikit 8 karakter.
                                    </p>
                                )}
                            </Field>
                            <Field id="password_confirmation" label="Ulangi kata sandi baru">
                                <Input
                                    id="password_confirmation"
                                    type="password"
                                    autoComplete="new-password"
                                    required
                                    value={password.data.password_confirmation}
                                    onChange={(e) => password.setData('password_confirmation', e.target.value)}
                                />
                            </Field>
                            <Button type="submit" variant="primary" className="self-start" disabled={password.processing}>
                                {password.processing ? 'Menyimpan...' : 'Ganti kata sandi'}
                            </Button>
                        </form>
                    </Card>
                </div>
            </div>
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
