import { Link } from '@inertiajs/react';
import { ChevronLeft, Printer } from 'lucide-react';

import { AuditTrail, type AuditEntry } from '@/components/erp/AuditTrail';
import { Card } from '@/components/erp/Card';
import { DataTable, type Column } from '@/components/erp/DataTable';
import { DocActions } from '@/components/erp/DocActions';
import { DocStatusBadge } from '@/components/erp/DocStatusBadge';
import { LedgerImpact, type JournalRow, type StockRow } from '@/components/erp/LedgerImpact';
import { LinkedDocs } from '@/components/erp/LinkedDocs';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { AppLayout } from '@/layouts/AppLayout';
import { NONE, date, qty, rupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { DebitCredit, DocAction, DocStatus, DocTypeMeta, FlowStep } from '@/types';

type Field = { label: string; value: string | null; kind: 'mono' | 'date' | 'strong' | 'text' };
type ItemLine = { item: string; unit: string; direction: 'in' | 'out' | null; batch: string | null; expiry: string | null; qty: number; rate: number | null; amount: number | null };
type Lines =
    | { kind: 'items'; showBatch: boolean; showDirection: boolean; priceLabel: string | null; rows: ItemLine[] }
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
        <AppLayout title={doc.no} trail={[doc.no]}>
            <div className="flex flex-col gap-[18px]">
                <div className="print-only hidden border-b border-garis pb-3">
                    <p className="text-[11px] font-semibold tracking-wider text-redup uppercase">PT Kebaikan Alam Indonesia · ARAMU</p>
                    <p className="text-[13px] text-redup">Dokumen Resmi ERP</p>
                </div>

                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <Link
                            href={docType.indexUrl}
                            className="no-print inline-flex min-h-[44px] items-center gap-1 font-semibold text-hutan-500 underline-offset-[3px] hover:text-hutan hover:underline md:min-h-0"
                        >
                            <ChevronLeft className="size-4" aria-hidden="true" />
                            Kembali ke {docType.label}
                        </Link>
                        <p className="eyebrow mt-3">{docType.label}</p>
                        <div className="mt-1 flex flex-wrap items-center gap-3">
                            <h1 className="font-mono text-[22px] font-bold">{doc.no}</h1>
                            <DocStatusBadge status={doc.status} />
                        </div>
                        <p className="mt-1.5 max-w-[760px] text-redup">{docType.description}</p>
                    </div>
                    <Button type="button" className="no-print mt-3" onClick={() => window.print()}>
                        <Printer className="size-4" aria-hidden="true" />
                        Cetak
                    </Button>
                </div>

                <div className="no-print">
                    <DocActions actions={actions} />
                </div>

                <div className="flex flex-wrap items-start gap-5">
                    <div className="flex min-w-0 flex-[3_1_560px] flex-col gap-4">
                        <Card>
                            <dl className="grid grid-cols-[repeat(auto-fill,minmax(190px,1fr))] gap-x-5 gap-y-3.5">
                                {doc.fields.map((f) => (
                                    <div key={f.label}>
                                        <dt className="text-xs font-medium text-redup">{f.label}</dt>
                                        <dd className={cn('mt-0.5', f.kind === 'mono' && 'code font-semibold', f.kind === 'strong' && 'font-semibold')}>
                                            {f.kind === 'date' ? date(f.value) : (f.value ?? NONE)}
                                        </dd>
                                    </div>
                                ))}
                            </dl>
                            {doc.note && <p className="mt-3.5 rounded-lg border border-garis bg-kanvas px-3.5 py-[11px] text-[13px] text-tinta-2">{doc.note}</p>}
                        </Card>

                        <DocLines lines={doc.lines} />

                        {doc.totals.length > 0 && (
                            <div className="flex justify-end">
                                <dl className="flex w-full max-w-[400px] flex-col gap-1">
                                    {doc.totals.map((t) => (
                                        <div
                                            key={t.label}
                                            className={cn(
                                                'flex justify-between gap-4 py-1',
                                                t.tone === 'strong' && 'mt-1 border-t border-garis pt-2.5 text-[15px] font-bold',
                                                t.tone === 'muted' && 'text-redup',
                                            )}
                                        >
                                            <dt>{t.label}</dt>
                                            <dd className="tabular-nums">{rupiah(t.amount)}</dd>
                                        </div>
                                    ))}
                                </dl>
                            </div>
                        )}
                    </div>

                    <aside className="no-print flex min-w-0 flex-[2_1_360px] flex-col gap-4">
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
                    { header: 'Standar', cell: (r) => <span className="text-redup">{r.standard}</span> },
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
            cell: (r) => <span className={cn('font-semibold', r.direction === 'in' ? 'text-hutan-500' : 'text-rosela')}>{r.direction === 'in' ? 'Masuk' : 'Keluar'}</span>,
        });
    }
    if (lines.showBatch) {
        // Bets dan kedaluwarsanya satu identitas, jadi ditumpuk dalam satu kolom supaya tabel muat di samping panel kanan.
        columns.push({
            header: 'Bets',
            cell: (r) => (
                <>
                    <span className="code block">{r.batch ?? NONE}</span>
                    {r.expiry && <span className="block text-xs text-redup">Kedaluwarsa {date(r.expiry)}</span>}
                </>
            ),
        });
    }
    columns.push({ header: 'Qty', align: 'right', cell: (r) => qty(r.qty, r.unit) });
    if (lines.priceLabel) {
        columns.push({ header: lines.priceLabel, align: 'right', cell: (r) => (r.rate === null ? NONE : rupiah(r.rate)) });
    }
    columns.push({ header: 'Jumlah', align: 'right', cell: (r) => <span className="font-semibold">{r.amount === null ? NONE : rupiah(r.amount)}</span> });

    return <DataTable minWidth={560} rows={lines.rows} rowKey={(r) => `${r.item}-${r.batch ?? ''}-${r.direction ?? ''}`} columns={columns} />;
}
