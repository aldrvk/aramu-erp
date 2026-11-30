import { NONE, qty, rupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { DebitCredit } from '@/types';

import { Card, CardTitle } from './Card';
import { DataTable } from './DataTable';

export type JournalRow = { account: string; name: string; debit: number; credit: number; reversal: boolean };
export type StockRow = { item: string; batch: string | null; qty: number; unit: string; reversal: boolean };

/** Panel "Dampak ke buku besar dan stok": baris gl_entries dan stock_ledger_entries yang ditulis dokumen ini. */
export function LedgerImpact({ note, journal, journalTotals: totals, stock }: { note: string; journal: JournalRow[]; journalTotals: DebitCredit; stock: StockRow[] }) {
    const money = (v: number) => (v ? rupiah(v) : '');

    return (
        <Card>
            <CardTitle>Dampak ke buku besar dan stok</CardTitle>
            <p className="mb-3 text-[13px] text-ink-soft">{note}</p>

            {journal.length > 0 && (
                <div className="mb-3.5">
                    <div className="mb-1.5 font-mono text-xs font-semibold text-ink-soft">gl_entries</div>
                    <DataTable
                        dense
                        rows={journal}
                        rowKey={(r) => `${r.account}-${r.reversal}-${r.debit}`}
                        columns={[
                            {
                                header: 'Akun',
                                cell: (r) => (
                                    <span className={cn(r.reversal && 'text-ink-soft')}>
                                        {r.account} {r.name}
                                        {r.reversal && ' (pembalik)'}
                                    </span>
                                ),
                            },
                            { header: 'Debit', align: 'right', cell: (r) => money(r.debit) },
                            { header: 'Kredit', align: 'right', cell: (r) => money(r.credit) },
                        ]}
                        footer={
                            <tr>
                                <td className="px-3 py-2">{totals.balanced ? 'Total, seimbang' : 'Total, TIDAK seimbang'}</td>
                                <td className="px-3 py-2 text-right whitespace-nowrap tabular-nums">{rupiah(totals.debit)}</td>
                                <td className="px-3 py-2 text-right whitespace-nowrap tabular-nums">{rupiah(totals.credit)}</td>
                            </tr>
                        }
                    />
                </div>
            )}

            {stock.length > 0 && (
                <div>
                    <div className="mb-1.5 font-mono text-xs font-semibold text-ink-soft">stock_ledger_entries</div>
                    <DataTable
                        dense
                        rows={stock}
                        rowKey={(r) => `${r.item}-${r.batch}-${r.reversal}`}
                        columns={[
                            {
                                header: 'Item',
                                cell: (r) => (
                                    <span className={cn(r.reversal && 'text-ink-soft')}>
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
                                    <span className={cn('font-semibold', r.reversal ? 'text-ink-soft' : r.qty > 0 ? 'text-pos' : 'text-neg')}>
                                        {r.qty > 0 && '+'}
                                        {qty(r.qty, r.unit)}
                                    </span>
                                ),
                            },
                        ]}
                    />
                </div>
            )}
        </Card>
    );
}
