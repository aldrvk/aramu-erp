import { Link, router } from '@inertiajs/react';
import { useState } from 'react';

import { DataTable } from '@/components/erp/DataTable';
import { DocStatusBadge } from '@/components/erp/DocStatusBadge';
import { PageHeader } from '@/components/erp/PageHeader';
import { Segmented } from '@/components/erp/Segmented';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { AppLayout } from '@/layouts/AppLayout';
import { NONE, date, docValue } from '@/lib/format';
import { useCan } from '@/lib/permissions';
import type { DocStatus, DocTypeMeta, DocValue } from '@/types';

type Row = { no: string; href: string; party: string; date: string; sourceNo: string | null; value: DocValue; status: DocStatus };
type Props = { docType: DocTypeMeta; createUrl: string | null; createMethod: 'get' | 'post'; hint: string | null; documents: Row[] };
type Filter = 'all' | DocStatus;

const PAGE_SIZE = 20;

const FILTERS: { value: Filter; label: string }[] = [
    { value: 'all', label: 'Semua' },
    { value: 'draft', label: 'Draf' },
    { value: 'submitted', label: 'Final' },
    { value: 'cancelled', label: 'Dibatalkan' },
];

export default function DocumentIndex({ docType, createUrl, createMethod, hint, documents }: Props) {
    const can = useCan();
    const [filter, setFilter] = useState<Filter>('all');
    const [query, setQuery] = useState('');
    const [page, setPage] = useState(1);

    const q = query.trim().toLowerCase();
    const filtered = documents.filter((d) => {
        if (filter !== 'all' && d.status !== filter) return false;
        if (!q) return true;
        return d.no.toLowerCase().includes(q) || d.party.toLowerCase().includes(q) || (d.sourceNo?.toLowerCase().includes(q) ?? false);
    });

    const totalPages = Math.max(1, Math.ceil(filtered.length / PAGE_SIZE));
    const currentPage = Math.min(page, totalPages);
    const rows = filtered.slice((currentPage - 1) * PAGE_SIZE, currentPage * PAGE_SIZE);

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

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <Segmented
                        label="Saring menurut status"
                        value={filter}
                        onChange={(v) => {
                            setFilter(v);
                            setPage(1);
                        }}
                        options={FILTERS.map((f) => ({ value: f.value, label: `${f.label} (${count(f.value)})` }))}
                    />
                    <Input
                        type="search"
                        aria-label="Cari nomor atau pihak"
                        placeholder="Cari nomor / pihak..."
                        className="h-9 w-full sm:w-[240px]"
                        value={query}
                        onChange={(e) => {
                            setQuery(e.target.value);
                            setPage(1);
                        }}
                    />
                </div>

                <DataTable
                    minWidth={820}
                    rows={rows}
                    rowKey={(d) => d.no}
                    rowHref={(d) => d.href}
                    empty={
                        documents.length === 0
                            ? `Belum ada ${docType.label}.${docType.fromSource ? ' Dokumen ini dibuat dari dokumen sumber yang sudah final.' : ''}`
                            : 'Tidak ada dokumen yang cocok dengan filter.'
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

                {totalPages > 1 && (
                    <div className="flex items-center justify-between text-[13px] text-redup">
                        <span>
                            Halaman {currentPage} dari {totalPages} ({filtered.length} dokumen)
                        </span>
                        <div className="flex items-center gap-2">
                            <Button type="button" disabled={currentPage <= 1} onClick={() => setPage((p) => p - 1)}>
                                Sebelumnya
                            </Button>
                            <Button type="button" disabled={currentPage >= totalPages} onClick={() => setPage((p) => p + 1)}>
                                Berikutnya
                            </Button>
                        </div>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
