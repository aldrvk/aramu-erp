import { Link } from '@inertiajs/react';

import { AuditTrail, type AuditEntry } from '@/components/erp/AuditTrail';
import { Card } from '@/components/erp/Card';
import { DataTable, type Column } from '@/components/erp/DataTable';
import { DocActions } from '@/components/erp/DocActions';
import { DocStatusBadge } from '@/components/erp/DocStatusBadge';
import { LedgerImpact, type JournalRow, type StockRow } from '@/components/erp/LedgerImpact';
import { LinkedDocs } from '@/components/erp/LinkedDocs';
import { Badge } from '@/components/ui/badge';
import { AppLayout } from '@/layouts/AppLayout';
import { NONE, date, qty, rupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { DebitCredit, DocAction, DocStatus, DocTypeMeta, FlowStep } from '@/types';

type Field = { label: string; value: string | null; kind: 'mono' | 'date' | 'strong' | 'text' };
type ItemLine = { item: string; unit: string; direction: 'in' | 'out' | null; batch: string | null; expiry: string | null; qty: number; rate: number; amount: number };
type Lines =
    | { kind: 'items'; showBatch: boolean; showDirection: boolean; priceLabel: string; rows: ItemLine[] }
    | { kind: 'payment'; rows: { description: string; amount: number }[] }
    | { kind: 'checks'; rows: { parameter: string; standard: string; result: string }[] };
type Total = { label: string; amount: number; tone: 'strong' | 'muted' | null };

type Props = {
    docType: DocTypeMeta;
    document: { no: string; status: DocStatus; note: string | null; fields: Field[]; lines: Lines; totals: Total[] };
    actions: DocAction[];
    flow: FlowStep[];
    impact: { note: string; journal: JournalRow[]; journalTotals: DebitCredit; stock: StockRow[] };
    audit: AuditEntry[];
};

export default function DocumentShow({ docType, document: doc, actions, flow, impact, audit }: Props) {
    return (
        <AppLayout title={doc.no} crumb={`${docType.label} / ${doc.no}`}>
            <div className="flex max-w-[1240px] flex-col gap-[18px]">
                <div>
                    <Link href={docType.indexUrl} className="inline-flex min-h-[44px] items-center font-medium text-accent hover:underline md:min-h-0">
                        Kembali ke {docType.label}
                    </Link>
                    <div className="mt-2.5 flex flex-wrap items-center gap-3">
                        <h1 className="font-mono text-[22px] font-bold">{doc.no}</h1>
                        <DocStatusBadge status={doc.status} />
                        <span className="text-ink-soft">{docType.label}</span>
                    </div>
                    <p className="mt-1.5 max-w-[760px] text-ink-soft">{docType.description}</p>
                </div>

                <DocActions actions={actions} />

                <div className="flex flex-wrap items-start gap-5">
                    <div className="flex min-w-0 flex-[3_1_560px] flex-col gap-4">
                        <Card>
                            <dl className="grid grid-cols-[repeat(auto-fill,minmax(190px,1fr))] gap-x-5 gap-y-3.5">
                                {doc.fields.map((f) => (
                                    <div key={f.label}>
                                        <dt className="text-xs text-ink-soft">{f.label}</dt>
                                        <dd className={cn('mt-0.5', f.kind === 'mono' && 'code font-semibold', f.kind === 'strong' && 'font-semibold')}>
                                            {f.kind === 'date' ? date(f.value) : (f.value ?? NONE)}
                                        </dd>
                                    </div>
                                ))}
                            </dl>
                            {doc.note && <p className="mt-3.5 rounded-lg bg-subtle px-3 py-2.5">{doc.note}</p>}
                        </Card>

                        <DocLines lines={doc.lines} />

                        {doc.totals.length > 0 && (
                            <div className="flex justify-end">
                                <dl className="flex w-full max-w-[400px] flex-col gap-1.5">
                                    {doc.totals.map((t) => (
                                        <div key={t.label} className={cn('flex justify-between gap-4', t.tone === 'strong' && 'font-semibold', t.tone === 'muted' && 'text-ink-soft')}>
                                            <dt>{t.label}</dt>
                                            <dd className="tabular-nums">{rupiah(t.amount)}</dd>
                                        </div>
                                    ))}
                                </dl>
                            </div>
                        )}
                    </div>

                    <aside className="flex min-w-0 flex-[2_1_360px] flex-col gap-4">
                        <LinkedDocs steps={flow} />
                        <LedgerImpact {...impact} />
                        <AuditTrail entries={audit} />
                    </aside>
                </div>
            </div>
        </AppLayout>
    );
}

function DocLines({ lines }: { lines: Lines }) {
    if (lines.kind === 'payment') {
        return (
            <DataTable
                rows={lines.rows}
                rowKey={(r) => r.description}
                columns={[
                    { header: 'Keterangan', cell: (r) => r.description },
                    { header: 'Jumlah', align: 'right', cell: (r) => <span className="font-semibold">{rupiah(r.amount)}</span> },
                ]}
            />
        );
    }

    if (lines.kind === 'checks') {
        return (
            <DataTable
                minWidth={640}
                rows={lines.rows}
                rowKey={(r) => r.parameter}
                columns={[
                    { header: 'Parameter', cell: (r) => r.parameter },
                    { header: 'Standar (contoh)', cell: (r) => <span className="text-ink-soft">{r.standard}</span> },
                    { header: 'Hasil', cell: (r) => <span className="font-semibold">{r.result}</span> },
                    { header: 'Status', cell: () => <Badge tone="final">Sesuai</Badge> },
                ]}
            />
        );
    }

    const columns: Column<ItemLine>[] = [{ header: 'Item', className: 'min-w-[130px]', cell: (r) => <span className="font-semibold">{r.item}</span> }];
    if (lines.showDirection) {
        columns.push({
            header: 'Arah',
            cell: (r) => <span className={cn('font-semibold', r.direction === 'in' ? 'text-pos' : 'text-neg')}>{r.direction === 'in' ? 'Masuk' : 'Keluar'}</span>,
        });
    }
    if (lines.showBatch) {
        // Bets dan kedaluwarsanya satu identitas, jadi ditumpuk dalam satu kolom supaya tabel muat di samping panel kanan.
        columns.push({
            header: 'Bets',
            cell: (r) => (
                <>
                    <span className="code block">{r.batch ?? NONE}</span>
                    {r.expiry && <span className="block text-xs text-ink-soft">Kedaluwarsa {date(r.expiry)}</span>}
                </>
            ),
        });
    }
    columns.push(
        { header: 'Qty', align: 'right', cell: (r) => qty(r.qty, r.unit) },
        { header: lines.priceLabel, align: 'right', cell: (r) => rupiah(r.rate) },
        { header: 'Jumlah', align: 'right', cell: (r) => <span className="font-semibold">{rupiah(r.amount)}</span> },
    );

    return <DataTable minWidth={560} rows={lines.rows} rowKey={(r) => `${r.item}-${r.batch}-${r.direction}`} columns={columns} />;
}
