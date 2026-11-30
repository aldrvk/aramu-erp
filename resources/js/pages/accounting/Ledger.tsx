import { Card, CardTitle } from '@/components/erp/Card';
import { DataTable } from '@/components/erp/DataTable';
import { PageHeader } from '@/components/erp/PageHeader';
import { Badge } from '@/components/ui/badge';
import { AppLayout } from '@/layouts/AppLayout';
import { rupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { DebitCredit } from '@/types';

type TrialRow = { code: string; name: string; debit: number; credit: number };
type Line = { label: string; amount: number; strong: boolean };
type Props = { trialBalance: TrialRow[]; totals: DebitCredit; profitLoss: Line[]; balanceSheet: Line[] };

export default function Ledger({ trialBalance, totals, profitLoss, balanceSheet }: Props) {
    const money = (v: number) => (v ? rupiah(v) : '');

    return (
        <AppLayout title="Buku Besar & Laporan">
            <div className="flex max-w-[1180px] flex-col gap-[18px]">
                <PageHeader
                    title="Buku Besar & Laporan"
                    description="Semua angka dijumlahkan dari gl_entries yang ditulis oleh dokumen final. Setelah Kernel dokumen (M2) aktif, memfinalkan faktur atau tagihan langsung mengubah angka di halaman ini."
                />
                <div className="flex flex-wrap items-start gap-5">
                    <section className="min-w-0 flex-[3_1_520px]">
                        <div className="mb-3 flex items-center justify-between gap-3">
                            <h2 className="text-[15px] font-semibold">Neraca saldo</h2>
                            <Badge tone={totals.balanced ? 'final' : 'danger'}>{totals.balanced ? 'Debit = Kredit, seimbang' : 'Tidak seimbang'}</Badge>
                        </div>
                        <DataTable
                            rows={trialBalance}
                            rowKey={(r) => r.code}
                            columns={[
                                { header: 'Kode', className: 'w-[70px]', cell: (r) => <span className="code">{r.code}</span> },
                                { header: 'Akun', cell: (r) => r.name },
                                { header: 'Debit', align: 'right', cell: (r) => money(r.debit) },
                                { header: 'Kredit', align: 'right', cell: (r) => money(r.credit) },
                            ]}
                            footer={
                                <tr>
                                    <td className="px-4 py-2.5" />
                                    <td className="px-4 py-2.5">Total</td>
                                    <td className="px-4 py-2.5 text-right whitespace-nowrap tabular-nums">{rupiah(totals.debit)}</td>
                                    <td className="px-4 py-2.5 text-right whitespace-nowrap tabular-nums">{rupiah(totals.credit)}</td>
                                </tr>
                            }
                        />
                    </section>

                    <section className="flex min-w-0 flex-[2_1_340px] flex-col gap-4">
                        <Card>
                            <CardTitle>Laba rugi (November 2026)</CardTitle>
                            <Statement lines={profitLoss} />
                            <p className="mt-3 text-xs text-ink-soft">Biaya tenaga kerja dan overhead produksi belum dihitung pada lingkup awal.</p>
                        </Card>
                        <Card>
                            <CardTitle>Neraca ringkas</CardTitle>
                            <Statement lines={balanceSheet} />
                        </Card>
                    </section>
                </div>
            </div>
        </AppLayout>
    );
}

function Statement({ lines }: { lines: Line[] }) {
    return (
        <dl className="flex flex-col gap-2">
            {lines.map((l) => (
                <div key={l.label} className={cn('flex justify-between gap-3', l.strong && 'font-semibold')}>
                    <dt>{l.label}</dt>
                    <dd className="tabular-nums">{rupiah(l.amount)}</dd>
                </div>
            ))}
        </dl>
    );
}
