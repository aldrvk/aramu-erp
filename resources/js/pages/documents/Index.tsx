import { Link, router } from '@inertiajs/react';
import { useState } from 'react';

import { DataTable } from '@/components/erp/DataTable';
import { DocStatusBadge } from '@/components/erp/DocStatusBadge';
import { PageHeader } from '@/components/erp/PageHeader';
import { Segmented } from '@/components/erp/Segmented';
import { Button } from '@/components/ui/button';
import { AppLayout } from '@/layouts/AppLayout';
import { NONE, date, docValue } from '@/lib/format';
import { useCan } from '@/lib/permissions';
import type { DocStatus, DocTypeMeta, DocValue } from '@/types';

type Row = { no: string; href: string; party: string; date: string; sourceNo: string | null; value: DocValue; status: DocStatus };
type Props = { docType: DocTypeMeta; createUrl: string | null; createMethod: 'get' | 'post'; hint: string | null; documents: Row[] };
type Filter = 'all' | DocStatus;

const FILTERS: { value: Filter; label: string }[] = [
    { value: 'all', label: 'Semua' },
    { value: 'draft', label: 'Draf' },
    { value: 'submitted', label: 'Final' },
    { value: 'cancelled', label: 'Dibatalkan' },
];

export default function DocumentIndex({ docType, createUrl, createMethod, hint, documents }: Props) {
    const can = useCan();
    const [filter, setFilter] = useState<Filter>('all');
    const rows = documents.filter((d) => filter === 'all' || d.status === filter);
    const count = (f: Filter) => documents.filter((d) => f === 'all' || d.status === f).length;
    const canCreate = createUrl !== null && can(`${docType.key}.create`);

    return (
        <AppLayout title={docType.label}>
            <div className="flex flex-col gap-4">
                <PageHeader
                    title={docType.label}
                    description={docType.description}
                    meta={`Dibuat oleh ${docType.createdBy} · Difinalkan oleh ${docType.submittedBy} · Dibatalkan oleh ${docType.cancelledBy}`}
                    actions={
                        canCreate && (
                            <Button variant="primary" onClick={() => router.visit(createUrl, { method: createMethod })}>
                                Buat {docType.label}
                            </Button>
                        )
                    }
                />
                {(hint || !can(`${docType.key}.create`)) && (
                    <p className="rounded-lg border border-garis bg-muka px-3.5 py-[11px] text-[13px] text-tinta-2">{hint ?? 'Peran Anda hanya bisa melihat daftar ini.'}</p>
                )}

                <Segmented
                    label="Saring menurut status"
                    value={filter}
                    onChange={setFilter}
                    options={FILTERS.map((f) => ({ value: f.value, label: `${f.label} (${count(f.value)})` }))}
                />

                <DataTable
                    minWidth={820}
                    rows={rows}
                    rowKey={(d) => d.no}
                    rowHref={(d) => d.href}
                    empty={
                        documents.length === 0
                            ? `Belum ada ${docType.label}.${docType.fromSource ? ' Dokumen ini dibuat dari dokumen sumber yang sudah final.' : ''}`
                            : 'Tidak ada dokumen dengan status ini. Pilih filter lain.'
                    }
                    columns={[
                        {
                            header: 'Nomor',
                            cell: (d) => (
                                <Link href={d.href} className="code font-semibold text-tinta hover:text-hutan-500 hover:underline">
                                    {d.no}
                                </Link>
                            ),
                        },
                        { header: docType.partyLabel, cell: (d) => d.party },
                        { header: 'Tanggal', cell: (d) => <span className="text-redup">{date(d.date)}</span> },
                        { header: 'Sumber', cell: (d) => <span className="code text-redup">{d.sourceNo ?? NONE}</span> },
                        { header: 'Nilai', align: 'right', cell: (d) => docValue(d.value) },
                        { header: 'Status', cell: (d) => <DocStatusBadge status={d.status} /> },
                    ]}
                />
            </div>
        </AppLayout>
    );
}
