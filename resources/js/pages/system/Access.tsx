import { Card, CardTitle } from '@/components/erp/Card';
import { DataTable, type Column } from '@/components/erp/DataTable';
import { PageHeader } from '@/components/erp/PageHeader';
import { AppLayout } from '@/layouts/AppLayout';
import { NONE } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { RoleProfile } from '@/types';

type MatrixRow = { label: string; cells: string[] };
type Props = { roles: { key: string; short: string }[]; matrix: MatrixRow[]; users: RoleProfile[] };

const RULES = [
    'Pembuat dan penyetuju dipisah. Pengadaan membuat PO, Manajer yang memfinalkan. Gudang mencatat opname, Manajer yang menyetujui koreksi stok.',
    'Hanya Manajer yang boleh membatalkan dokumen final. Pembatalan tidak menghapus data, tetapi menambah baris pembalik.',
    'Dokumen yang sudah punya turunan final tidak bisa dibatalkan sebelum turunannya dibatalkan.',
    'Admin mengelola pengguna, peran, dan data master, tetapi tidak membuat transaksi.',
    'Aksi yang tidak diizinkan ditolak server dengan HTTP 403, walaupun tombolnya dipaksa muncul.',
];

export default function Access({ roles, matrix, users }: Props) {
    const columns: Column<MatrixRow>[] = [
        { header: 'Dokumen / halaman', cell: (r) => <span className="font-semibold">{r.label}</span> },
        ...roles.map((role, i) => ({
            header: role.short,
            cell: (r: MatrixRow) => (
                <span className={cn('code', !r.cells[i] && 'text-ink-soft', r.cells[i].length > 1 && 'font-semibold text-pos')}>
                    {r.cells[i] || NONE}
                </span>
            ),
        })),
    ];

    return (
        <AppLayout title="Pengguna & Hak Akses">
            <div className="flex max-w-[1240px] flex-col gap-[18px]">
                <PageHeader
                    title="Pengguna & Hak Akses"
                    description="Izin diberikan per aksi pada setiap jenis dokumen: L = lihat, B = buat dan ubah draf, F = finalkan (submit), C = batalkan (cancel). Menu yang tidak boleh dilihat tidak muncul, dan setiap aksi diperiksa lagi di server."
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
                        <h2 className="mb-3 text-[15px] font-semibold">Akun demo</h2>
                        <DataTable
                            rows={users}
                            rowKey={(u) => u.key}
                            columns={[
                                { header: 'Akun', className: 'w-[170px]', cell: (u) => <span className="code font-semibold">{u.user}</span> },
                                {
                                    header: 'Peran',
                                    cell: (u) => (
                                        <>
                                            <span className="block">{u.label}</span>
                                            <span className="block text-[12.5px] text-ink-soft">{u.description}</span>
                                        </>
                                    ),
                                },
                            ]}
                        />
                    </section>
                </div>
            </div>
        </AppLayout>
    );
}
