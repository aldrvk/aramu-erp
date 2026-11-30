import { useState } from 'react';

import { NONE, qty, rupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { DebitCredit } from '@/types';

import { Card, CardTitle } from './Card';
import { DataTable } from './DataTable';
import { Segmented } from './Segmented';

export type JournalRow = { account: string; name: string; debit: number; credit: number; reversal: boolean };
export type StockRow = { item: string; batch: string | null; qty: number; unit: string; reversal: boolean };

type Props = { note: string; journal: JournalRow[]; journalTotals: DebitCredit; stock: StockRow[] };

/** Jurnal dan mutasi stok yang ditulis dokumen ini. Baris pembalik tampil redup. */
export function LedgerImpact({ note, journal, journalTotals: totals, stock }: Props) {
    const [view, setView] = useState<'journal' | 'stock'>(journal.length > 0 || stock.length === 0 ? 'journal' : 'stock');
    const money = (v: number) => (v ? rupiah(v) : '');
    const hasBoth = journal.length > 0 && stock.length > 0;

    return (
        <Card>
            <CardTitle>Dampak ke jurnal dan stok</CardTitle>
            <p className="mb-3 text-[13px] text-redup">{note}</p>

            {hasBoth && (
                <div className="mb-3">
                    <Segmented
                        label="Tampilkan dampak"
                        value={view}
                        onChange={setView}
                        options={[
                            { value: 'journal', label: `Jurnal (${journal.length})` },
                            { value: 'stock', label: `Mutasi stok (${stock.length})` },
                        ]}
                    />
                </div>
            )}

            {view === 'journal' && journal.length > 0 && (
                <DataTable
                    dense
                    rows={journal}
                    rowKey={(r) => `${r.account}-${r.reversal}-${r.debit}`}
                    columns={[
                        {
                            header: 'Akun',
                            cell: (r) => (
                                <span className={cn(r.reversal && 'text-redup')}>
                                    <span className="code">{r.account}</span> {r.name}
                                    {r.reversal && ' (pembalik)'}
                                </span>
                            ),
                        },
                        { header: 'Debit', align: 'right', cell: (r) => money(r.debit) },
                        { header: 'Kredit', align: 'right', cell: (r) => money(r.credit) },
                    ]}
                    footer={
                        <tr>
                            <td className={cn('px-3 py-2', !totals.balanced && 'text-rosela')}>{totals.balanced ? 'Total, seimbang' : 'Total, tidak seimbang'}</td>
                            <td className="px-3 py-2 text-right whitespace-nowrap tabular-nums">{rupiah(totals.debit)}</td>
                            <td className="px-3 py-2 text-right whitespace-nowrap tabular-nums">{rupiah(totals.credit)}</td>
                        </tr>
                    }
                />
            )}

            {view === 'stock' && stock.length > 0 && (
                <DataTable
                    dense
                    rows={stock}
                    rowKey={(r) => `${r.item}-${r.batch}-${r.reversal}`}
                    columns={[
                        {
                            header: 'Item',
                            cell: (r) => (
                                <span className={cn(r.reversal && 'text-redup')}>
                                    {r.item}
                                    {r.reversal && ' (pembalik)'}
                                </span>
                            ),
                        },
                        { header: 'Bets', cell: (r) => <span className="code">{r.batch ?? NONE}</span> },
                        {
                            header: 'Qty',
                            align: 'right',
                            cell: (r) => (
                                <span className={cn('font-semibold', r.reversal ? 'text-redup' : r.qty > 0 ? 'text-hutan-500' : 'text-rosela')}>
                                    {r.qty > 0 && '+'}
                                    {qty(r.qty, r.unit)}
                                </span>
                            ),
                        },
                    ]}
                />
            )}
        </Card>
    );
}
