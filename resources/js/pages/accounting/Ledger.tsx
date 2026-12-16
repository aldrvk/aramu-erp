import { router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';

import { Card, CardTitle } from '@/components/erp/Card';
import { DataTable } from '@/components/erp/DataTable';
import { PageHeader } from '@/components/erp/PageHeader';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input, Label, Select } from '@/components/ui/input';
import { AppLayout } from '@/layouts/AppLayout';
import { downloadCsv } from '@/lib/csv';
import { date, rupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { DebitCredit } from '@/types';

type TrialRow = { code: string; name: string; debit: number; credit: number };
type Line = { label: string; amount: number; strong: boolean };
type AccountOption = { id: number; code: string; name: string };
type LedgerRow = { id: number; date: string; voucher: string; debit: number; credit: number; balance: number; reversal: boolean };
type AgingRow = { no: string; party: string; date: string; days: number; outstanding: number };
type Props = {
    filters?: { from: string; to: string; account_id: number | null };
    accounts?: AccountOption[];
    trialBalance: TrialRow[];
    totals: DebitCredit;
    profitLoss: Line[];
    balanceSheet: Line[];
    accountLedger?: LedgerRow[];
    receivableAging?: AgingRow[];
    payableAging?: AgingRow[];
    closedUntil?: string;
};

export default function Ledger({
    filters = { from: '', to: '', account_id: null },
    accounts = [],
    trialBalance,
    totals,
    profitLoss,
    balanceSheet,
    accountLedger = [],
    receivableAging = [],
    payableAging = [],
    closedUntil = '',
}: Props) {
    const [from, setFrom] = useState(filters.from);
    const [to, setTo] = useState(filters.to);
    const [accountId, setAccountId] = useState(filters.account_id ? String(filters.account_id) : '');
    const [periodDate, setPeriodDate] = useState(closedUntil);
    const [closingYear, setClosingYear] = useState('2026');
    const money = (v: number) => (v ? rupiah(v) : '');

    const applyFilter = (e: FormEvent) => {
        e.preventDefault();
        router.get('/ledger', { from: from || undefined, to: to || undefined, account_id: accountId || undefined }, { preserveState: true });
    };

    const savePeriod = (e: FormEvent) => {
        e.preventDefault();
        router.post('/ledger/close-period', { closed_until: periodDate || null });
    };

    return (
        <AppLayout title="Buku Besar & Laporan">
            <div className="flex flex-col gap-[18px]">
                <PageHeader
                    eyebrow="Keuangan"
                    title="Buku Besar & Laporan"
                    description="Neraca saldo, laba rugi, neraca ringkas, buku besar per akun, dan umur piutang/utang dari jurnal final."
                    actions={
                        <Button
                            type="button"
                            onClick={() =>
                                downloadCsv(
                                    'neraca-saldo.csv',
                                    ['Kode', 'Akun', 'Debit', 'Kredit'],
                                    trialBalance.map((r) => [r.code, r.name, r.debit, r.credit]),
                                )
                            }
                        >
                            Ekspor CSV
                        </Button>
                    }
                />

                <Card>
                    <form onSubmit={applyFilter} className="flex flex-wrap items-end gap-3">
                        <div className="flex flex-col gap-1">
                            <Label htmlFor="from">Dari tanggal</Label>
                            <Input id="from" type="date" value={from} onChange={(e) => setFrom(e.target.value)} />
                        </div>
                        <div className="flex flex-col gap-1">
                            <Label htmlFor="to">Sampai tanggal</Label>
                            <Input id="to" type="date" value={to} onChange={(e) => setTo(e.target.value)} />
                        </div>
                        <div className="flex min-w-[220px] flex-col gap-1">
                            <Label htmlFor="account_id">Buku besar akun</Label>
                            <Select id="account_id" value={accountId} onChange={(e) => setAccountId(e.target.value)}>
                                <option value="">Pilih akun...</option>
                                {accounts.map((a) => (
                                    <option key={a.id} value={a.id}>
                                        {a.code} — {a.name}
                                    </option>
                                ))}
                            </Select>
                        </div>
                        <Button type="submit" variant="primary">
                            Terapkan
                        </Button>
                        <Button type="button" onClick={() => router.get('/ledger')}>
                            Reset
                        </Button>
                    </form>
                </Card>

                <Card>
                    <form onSubmit={savePeriod} className="flex flex-wrap items-end gap-3">
                        <div className="flex flex-col gap-1">
                            <Label htmlFor="closed_until">Kunci periode akuntansi sampai</Label>
                            <Input id="closed_until" type="date" value={periodDate} onChange={(e) => setPeriodDate(e.target.value)} />
                        </div>
                        <Button type="submit" variant="primary">
                            Simpan kunci periode
                        </Button>
                        {closedUntil && (
                            <Button
                                type="button"
                                onClick={() => {
                                    setPeriodDate('');
                                    router.post('/ledger/close-period', { closed_until: null });
                                }}
                            >
                                Buka kunci
                            </Button>
                        )}
                        <span className="text-[12.5px] text-redup">
                            {closedUntil ? `Aktif: dokumen sampai ${date(closedUntil)} tidak bisa diposting atau dibatalkan.` : 'Belum ada periode yang dikunci.'}
                        </span>
                    </form>
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            router.post('/ledger/close-year', { year: Number(closingYear) });
                        }}
                        className="mt-3 flex flex-wrap items-end gap-3 border-t border-garis pt-3"
                    >
                        <div className="flex flex-col gap-1">
                            <Label htmlFor="closing_year">Tutup buku tahunan (pindah laba/rugi ke Modal)</Label>
                            <Input id="closing_year" type="number" min="2020" max="2099" value={closingYear} onChange={(e) => setClosingYear(e.target.value)} className="w-[120px]" />
                        </div>
                        <Button type="submit">Tutup buku tahun</Button>
                    </form>
                </Card>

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
                                    <td className="px-[18px] py-[11px]" />
                                    <td className="px-[18px] py-[11px]">Total</td>
                                    <td className="px-[18px] py-[11px] text-right whitespace-nowrap tabular-nums">{rupiah(totals.debit)}</td>
                                    <td className="px-[18px] py-[11px] text-right whitespace-nowrap tabular-nums">{rupiah(totals.credit)}</td>
                                </tr>
                            }
                        />
                    </section>

                    <section className="flex min-w-0 flex-[2_1_340px] flex-col gap-4">
                        <Card>
                            <CardTitle>Laba rugi</CardTitle>
                            <Statement lines={profitLoss} />
                            <p className="mt-3 text-xs text-redup">Biaya tenaga kerja dan overhead produksi belum dihitung pada lingkup awal.</p>
                        </Card>
                        <Card>
                            <CardTitle>Neraca ringkas</CardTitle>
                            <Statement lines={balanceSheet} />
                        </Card>
                    </section>
                </div>

                {filters.account_id && (
                    <section>
                        <h2 className="mb-3 text-[15px] font-semibold">Buku besar per akun</h2>
                        <DataTable
                            rows={accountLedger}
                            rowKey={(r) => String(r.id)}
                            empty="Tidak ada mutasi jurnal pada periode ini."
                            columns={[
                                { header: 'Tanggal', cell: (r) => date(r.date) },
                                { header: 'Dokumen', cell: (r) => <span className={cn('code', r.reversal && 'text-redup')}>{r.voucher}</span> },
                                { header: 'Debit', align: 'right', cell: (r) => money(r.debit) },
                                { header: 'Kredit', align: 'right', cell: (r) => money(r.credit) },
                                { header: 'Saldo berjalan', align: 'right', cell: (r) => <span className="font-semibold">{rupiah(r.balance)}</span> },
                            ]}
                        />
                    </section>
                )}

                <div className="flex flex-wrap items-start gap-5">
                    <section className="min-w-0 flex-[1_1_420px]">
                        <h2 className="mb-3 text-[15px] font-semibold">Umur piutang</h2>
                        <DataTable
                            rows={receivableAging}
                            rowKey={(r) => r.no}
                            empty="Tidak ada piutang terbuka."
                            columns={[
                                { header: 'Faktur', cell: (r) => <span className="code">{r.no}</span> },
                                { header: 'Pelanggan', cell: (r) => r.party },
                                { header: 'Umur', align: 'right', cell: (r) => `${r.days} hari` },
                                { header: 'Sisa', align: 'right', cell: (r) => rupiah(r.outstanding) },
                            ]}
                        />
                    </section>
                    <section className="min-w-0 flex-[1_1_420px]">
                        <h2 className="mb-3 text-[15px] font-semibold">Umur utang</h2>
                        <DataTable
                            rows={payableAging}
                            rowKey={(r) => r.no}
                            empty="Tidak ada utang terbuka."
                            columns={[
                                { header: 'Tagihan', cell: (r) => <span className="code">{r.no}</span> },
                                { header: 'Pemasok', cell: (r) => r.party },
                                { header: 'Umur', align: 'right', cell: (r) => `${r.days} hari` },
                                { header: 'Sisa', align: 'right', cell: (r) => rupiah(r.outstanding) },
                            ]}
                        />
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
