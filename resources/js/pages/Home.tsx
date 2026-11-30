import { Link, usePage } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';

import { DataTable } from '@/components/erp/DataTable';
import { KpiStrip } from '@/components/erp/KpiStrip';
import { PageHeader } from '@/components/erp/PageHeader';
import { AppLayout } from '@/layouts/AppLayout';
import { NONE } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Tile } from '@/types';

type Task = { no: string; href: string; label: string; party: string; what: string };
type AccessRow = { label: string; create: boolean; submit: boolean; cancel: boolean };

type Props = { intro: string; tiles: Tile[]; tasks: Task[]; noTaskText: string; waiting: Task[]; access: AccessRow[] };

export default function Home({ intro, tiles, tasks, noTaskText, waiting, access }: Props) {
    const user = usePage().props.auth?.user;

    return (
        <AppLayout title="Beranda">
            <div className="flex flex-col gap-[22px]">
                <PageHeader title={`Ruang kerja ${user?.roleLabel ?? user?.name ?? ''}`} description={intro} />

                <KpiStrip tiles={tiles} />

                <div className="flex flex-wrap items-start gap-5">
                    <section className="min-w-0 flex-[3_1_460px]">
                        <h2 className="mb-3 text-[15px] font-semibold">Perlu tindakan Anda ({tasks.length})</h2>
                        <TaskList tasks={tasks} empty={noTaskText} />
                        {waiting.length > 0 && (
                            <>
                                <h2 className="mt-5 mb-3 text-[15px] font-semibold">Draf Anda, menunggu persetujuan</h2>
                                <TaskList tasks={waiting} />
                            </>
                        )}
                    </section>

                    <section className="min-w-0 flex-[2_1_340px]">
                        <h2 className="mb-3 text-[15px] font-semibold">Hak akses Anda</h2>
                        <DataTable
                            dense
                            minWidth={380}
                            rows={access}
                            rowKey={(r) => r.label}
                            empty="Tidak ada dokumen transaksi."
                            columns={[
                                { header: 'Dokumen', cell: (r) => r.label },
                                { header: 'Buat', align: 'right', cell: (r) => <Mark on={r.create} /> },
                                { header: 'Finalkan', align: 'right', cell: (r) => <Mark on={r.submit} /> },
                                { header: 'Batalkan', align: 'right', cell: (r) => <Mark on={r.cancel} /> },
                            ]}
                        />
                    </section>
                </div>
            </div>
        </AppLayout>
    );
}

function Mark({ on }: { on: boolean }) {
    return <span className={cn('font-semibold', on ? 'text-hutan-500' : 'text-redup')}>{on ? 'Ya' : NONE}</span>;
}

function TaskList({ tasks, empty }: { tasks: Task[]; empty?: string }) {
    return (
        <div className="overflow-hidden rounded-[10px] border border-garis bg-muka">
            {tasks.map((t) => (
                <Link
                    key={`${t.no}-${t.what}`}
                    href={t.href}
                    className="grid w-full grid-cols-[minmax(130px,auto)_1fr_18px] items-center gap-3 border-b border-garis/70 px-[18px] py-3 text-left text-tinta transition-colors duration-150 last:border-b-0 hover:bg-pucuk-25"
                >
                    <span className="code font-semibold">{t.no}</span>
                    <span className="min-w-0">
                        <span className="block">
                            {t.label} · {t.party}
                        </span>
                        <span className="block text-[12.5px] text-redup">{t.what}</span>
                    </span>
                    <ChevronRight className="size-[18px] text-redup" aria-hidden="true" />
                </Link>
            ))}
            {tasks.length === 0 && <p className="p-[18px] text-redup">{empty}</p>}
        </div>
    );
}
