import { Card, CardTitle } from '@/components/erp/Card';
import { DataTable, type Column } from '@/components/erp/DataTable';
import { PageHeader } from '@/components/erp/PageHeader';
import { Badge } from '@/components/ui/badge';
import { AppLayout } from '@/layouts/AppLayout';
import { NONE } from '@/lib/format';
import { cn } from '@/lib/utils';

type MatrixRow = { label: string; cells: string[] };
type Account = { email: string; active: boolean; role: string | null; description: string | null };
type Props = { roles: { key: string; short: string }[]; matrix: MatrixRow[]; users: Account[] };

const RULES = [
    'Pembuat dan penyetuju dipisah: Pengadaan membuat PO, Gudang mencatat opname, dan Manajer yang memfinalkan keduanya.',
    'Hanya Manajer yang boleh membatalkan dokumen final, dan pembatalan menambah baris pembalik tanpa menghapus data.',
    'Dokumen yang sudah punya turunan final tidak bisa dibatalkan sebelum turunannya dibatalkan.',
    'Admin mengelola pengguna, peran, dan data master, tetapi tidak membuat transaksi.',
    'Aksi yang tidak diizinkan tetap ditolak server walaupun tombolnya dipaksa muncul.',
];

export default function Access({ roles, matrix, users }: Props) {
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
                                    cell: (u) => (
                                        <>
                                            <span className="block">{u.role ?? 'Tanpa peran'}</span>
                                            {u.description && <span className="block text-[12.5px] text-redup">{u.description}</span>}
                                        </>
                                    ),
                                },
                                { header: 'Status', cell: (u) => <Badge tone={u.active ? 'final' : 'draft'}>{u.active ? 'Aktif' : 'Nonaktif'}</Badge> },
                            ]}
                        />
                    </section>
                </div>
            </div>
        </AppLayout>
    );
}
