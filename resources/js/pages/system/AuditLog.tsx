import { router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';

import { Card } from '@/components/erp/Card';
import { DataTable } from '@/components/erp/DataTable';
import { PageHeader } from '@/components/erp/PageHeader';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input, Label, Select } from '@/components/ui/input';
import { AppLayout } from '@/layouts/AppLayout';

type LogRow = { id: number; time: string; user: string; event: string; subject: string; summary: string };
type Props = { filters: { event: string; q: string }; logs: LogRow[] };

const EVENT_META: Record<string, { label: string; tone: 'final' | 'danger' | 'warn' | 'draft' }> = {
    submitted: { label: 'Finalkan', tone: 'final' },
    cancelled: { label: 'Batalkan', tone: 'danger' },
    amended: { label: 'Revisi', tone: 'warn' },
    period_closing: { label: 'Periode', tone: 'warn' },
    user_created: { label: 'Buat akun', tone: 'final' },
    user_updated: { label: 'Ubah akun', tone: 'draft' },
};

export default function AuditLog({ filters, logs }: Props) {
    const [event, setEvent] = useState(filters.event);
    const [q, setQ] = useState(filters.q);

    const apply = (e: FormEvent) => {
        e.preventDefault();
        router.get('/audit-log', { event: event || undefined, q: q || undefined }, { preserveState: true });
    };

    return (
        <AppLayout title="Audit Log">
            <div className="flex flex-col gap-4">
                <PageHeader eyebrow="Sistem" title="Audit Log Perusahaan" description="Jejak append-only atas finalisasi, pembatalan, revisi dokumen, kunci periode, dan perubahan akun." />

                <Card>
                    <form onSubmit={apply} className="flex flex-wrap items-end gap-3">
                        <div className="flex flex-col gap-1">
                            <Label htmlFor="event">Kejadian</Label>
                            <Select id="event" value={event} onChange={(e) => setEvent(e.target.value)}>
                                <option value="">Semua kejadian</option>
                                {Object.entries(EVENT_META).map(([key, meta]) => (
                                    <option key={key} value={key}>
                                        {meta.label}
                                    </option>
                                ))}
                            </Select>
                        </div>
                        <div className="flex min-w-[240px] flex-col gap-1">
                            <Label htmlFor="q">Cari nomor / pengguna / ringkasan</Label>
                            <Input id="q" value={q} onChange={(e) => setQ(e.target.value)} placeholder="Contoh: PO-2026" />
                        </div>
                        <Button type="submit" variant="primary">
                            Terapkan
                        </Button>
                        <Button type="button" onClick={() => router.get('/audit-log')}>
                            Reset
                        </Button>
                    </form>
                </Card>

                <DataTable
                    rows={logs}
                    rowKey={(r) => String(r.id)}
                    empty="Belum ada aktivitas tercatat."
                    columns={[
                        { header: 'Waktu', cell: (r) => <span className="code text-redup">{r.time}</span> },
                        { header: 'Pelaku', cell: (r) => <span className="font-semibold">{r.user}</span> },
                        {
                            header: 'Aksi',
                            cell: (r) => {
                                const meta = EVENT_META[r.event] ?? { label: r.event, tone: 'draft' as const };
                                return <Badge tone={meta.tone}>{meta.label}</Badge>;
                            },
                        },
                        { header: 'Objek', cell: (r) => <span className="code">{r.subject}</span> },
                        { header: 'Ringkasan', cell: (r) => r.summary },
                    ]}
                />
            </div>
        </AppLayout>
    );
}
