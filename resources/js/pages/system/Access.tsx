import { router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { Card, CardTitle } from '@/components/erp/Card';
import { DataTable, type Column } from '@/components/erp/DataTable';
import { PageHeader } from '@/components/erp/PageHeader';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { FieldError, Input, Label, Select } from '@/components/ui/input';
import { AppLayout } from '@/layouts/AppLayout';
import { NONE } from '@/lib/format';
import { cn } from '@/lib/utils';

type MatrixRow = { label: string; cells: string[] };
type RoleOption = { key: string; label: string; short: string };
type Account = { id: number; name: string; email: string; active: boolean; roleKey: string | null; role: string | null; description: string | null };
type Props = { roles: RoleOption[]; matrix: MatrixRow[]; users: Account[]; canManage?: boolean };

const RULES = [
    'Pembuat dan penyetuju dipisah: Pengadaan membuat PO, Gudang mencatat opname, dan Manajer yang memfinalkan keduanya.',
    'Hanya Manajer yang boleh membatalkan dokumen final, dan pembatalan menambah baris pembalik tanpa menghapus data.',
    'Dokumen yang sudah punya turunan final tidak bisa dibatalkan sebelum turunannya dibatalkan.',
    'Admin mengelola pengguna, peran, dan data master, tetapi tidak membuat transaksi.',
    'Aksi yang tidak diizinkan tetap ditolak server walaupun tombolnya dipaksa muncul.',
];

export default function Access({ roles, matrix, users, canManage = false }: Props) {
    const form = useForm({
        name: '',
        email: '',
        password: '',
        role: roles[0]?.key ?? 'penjualan',
    });

    const addUser = (e: FormEvent) => {
        e.preventDefault();
        form.post('/access/users', { onSuccess: () => form.reset('name', 'email', 'password') });
    };

    const columns: Column<MatrixRow>[] = [
        { header: 'Dokumen / halaman', cell: (r) => <span className="font-semibold">{r.label}</span> },
        ...roles.map((role, i) => ({
            header: role.short,
            cell: (r: MatrixRow) => (
                <span className={cn('code', !r.cells[i] && 'text-redup', r.cells[i].length > 1 && 'font-semibold text-hutan-500')}>{r.cells[i] || NONE}</span>
            ),
        })),
    ];

    return (
        <AppLayout title="Pengguna & Hak Akses">
            <div className="flex flex-col gap-[18px]">
                <PageHeader
                    eyebrow="Sistem"
                    title="Pengguna & Hak Akses"
                    description="Izin per aksi pada setiap dokumen: L lihat, B buat dan ubah draf, F finalkan, C batalkan."
                />
                <DataTable minWidth={1000} rows={matrix} rowKey={(r) => r.label} columns={columns} />

                {canManage && (
                    <Card>
                        <CardTitle>Tambah pengguna</CardTitle>
                        <form onSubmit={addUser} className="grid grid-cols-[repeat(auto-fill,minmax(200px,1fr))] items-end gap-3">
                            <div className="flex flex-col gap-1">
                                <Label htmlFor="name">Nama</Label>
                                <Input id="name" required value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                                <FieldError id="name-error" message={form.errors.name} />
                            </div>
                            <div className="flex flex-col gap-1">
                                <Label htmlFor="email">Email</Label>
                                <Input id="email" type="email" required value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} />
                                <FieldError id="email-error" message={form.errors.email} />
                            </div>
                            <div className="flex flex-col gap-1">
                                <Label htmlFor="password">Kata sandi</Label>
                                <Input id="password" type="password" minLength={8} required value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} />
                                <FieldError id="password-error" message={form.errors.password} />
                            </div>
                            <div className="flex flex-col gap-1">
                                <Label htmlFor="role">Peran</Label>
                                <Select id="role" required value={form.data.role} onChange={(e) => form.setData('role', e.target.value)}>
                                    {roles.map((r) => (
                                        <option key={r.key} value={r.key}>
                                            {r.label}
                                        </option>
                                    ))}
                                </Select>
                            </div>
                            <Button type="submit" variant="primary" disabled={form.processing}>
                                {form.processing ? 'Menyimpan...' : 'Tambah akun'}
                            </Button>
                        </form>
                    </Card>
                )}

                <div className="flex flex-wrap items-start gap-5">
                    <Card className="min-w-0 flex-[1_1_420px]">
                        <CardTitle>Aturan pemisahan tugas</CardTitle>
                        <ul className="flex list-disc flex-col gap-2 pl-[18px] leading-normal">
                            {RULES.map((rule) => (
                                <li key={rule}>{rule}</li>
                            ))}
                        </ul>
                    </Card>
                    <section className="min-w-0 flex-[1_1_460px]">
                        <h2 className="mb-3 text-[15px] font-semibold">Akun</h2>
                        <DataTable
                            rows={users}
                            rowKey={(u) => u.email}
                            empty="Belum ada akun."
                            columns={[
                                { header: 'Email', cell: (u) => <span className="code font-semibold">{u.email}</span> },
                                {
                                    header: 'Peran',
                                    cell: (u) =>
                                        canManage ? (
                                            <Select
                                                aria-label={`Peran ${u.email}`}
                                                value={u.roleKey ?? ''}
                                                onChange={(e) => router.put(`/access/users/${u.id}`, { role: e.target.value, is_active: u.active })}
                                            >
                                                {roles.map((r) => (
                                                    <option key={r.key} value={r.key}>
                                                        {r.label}
                                                    </option>
                                                ))}
                                            </Select>
                                        ) : (
                                            <>
                                                <span className="block">{u.role ?? 'Tanpa peran'}</span>
                                                {u.description && <span className="block text-[12.5px] text-redup">{u.description}</span>}
                                            </>
                                        ),
                                },
                                { header: 'Status', cell: (u) => <Badge tone={u.active ? 'final' : 'draft'}>{u.active ? 'Aktif' : 'Nonaktif'}</Badge> },
                                ...(canManage
                                    ? [
                                          {
                                              header: 'Aksi',
                                              align: 'right' as const,
                                              cell: (u: Account) => (
                                                  <div className="flex justify-end gap-2">
                                                      <Button
                                                          type="button"
                                                          onClick={() => router.post(`/access/users/${u.id}/reset-password`, { password: 'password123' })}
                                                      >
                                                          Reset sandi
                                                      </Button>
                                                      <Button
                                                          type="button"
                                                          onClick={() => router.put(`/access/users/${u.id}`, { role: u.roleKey ?? roles[0]?.key, is_active: !u.active })}
                                                      >
                                                          {u.active ? 'Nonaktifkan' : 'Aktifkan'}
                                                      </Button>
                                                  </div>
                                              ),
                                          },
                                      ]
                                    : []),
                            ]}
                        />
                    </section>
                </div>
            </div>
        </AppLayout>
    );
}
