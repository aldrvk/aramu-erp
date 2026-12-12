import { Link, usePage } from '@inertiajs/react';
import { ChevronRight, Lock } from 'lucide-react';

import { Card, CardTitle } from '@/components/erp/Card';
import { DataTable } from '@/components/erp/DataTable';
import { KpiStrip } from '@/components/erp/KpiStrip';
import { PageHeader } from '@/components/erp/PageHeader';
import { AppLayout } from '@/layouts/AppLayout';
import { NONE } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Tile } from '@/types';

type Task = { no: string; href: string; label: string; party: string; what: string };
type AccessRow = { label: string; create: boolean; submit: boolean; cancel: boolean };
type FlowStep = { key: string; label: string; href: string; allowed: boolean; draft: number; submitted: number; waiting: number };
type FlowTrack = { title: string; steps: FlowStep[] };

type Props = {
    intro: string;
    tiles: Tile[];
    flows?: FlowTrack[];
    tasks: Task[];
    noTaskText: string;
    waiting: Task[];
    access: AccessRow[];
};

export default function Home({ intro, tiles, flows = [], tasks, noTaskText, waiting, access }: Props) {
    const user = usePage().props.auth?.user;

    return (
        <AppLayout title="Beranda">
            <div className="flex flex-col gap-[22px]">
                <PageHeader title={`Ruang kerja ${user?.roleLabel ?? user?.name ?? ''}`} description={intro} />

                <KpiStrip tiles={tiles} />

                {flows.length > 0 && (
                    <Card>
                        <CardTitle>Alur bisnis</CardTitle>
                        <div className="flex flex-col gap-3">
                            {flows.map((track) => (
                                <div key={track.title} className="grid grid-cols-[100px_1fr] items-center gap-3">
                                    <span className="text-[12.5px] font-semibold tracking-wide text-redup uppercase">{track.title}</span>
                                    <div className="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-4">
                                        {track.steps.map((step) =>
                                            step.allowed ? (
                                                <Link
                                                    key={step.key}
                                                    href={step.href}
                                                    className={cn(
                                                        'rounded-lg border px-3 py-2 text-[13px] transition-colors duration-150 hover:bg-pucuk-25',
                                                        step.waiting > 0 ? 'border-kunyit bg-kunyit-bg/40' : 'border-garis bg-muka',
                                                    )}
                                                >
                                                    <span className="block font-semibold text-tinta">{step.label}</span>
                                                    <span className="block text-[12px] text-redup tabular-nums">
                                                        {step.draft} draf · {step.submitted} final
                                                    </span>
                                                    {step.waiting > 0 && (
                                                        <span className="block text-[12px] font-semibold text-kunyit">{step.waiting} menunggu Anda</span>
                                                    )}
                                                </Link>
                                            ) : (
                                                <div
                                                    key={step.key}
                                                    className="flex items-center gap-2 rounded-lg border border-garis/70 bg-kanvas px-3 py-2 text-[13px] text-redup"
                                                >
                                                    <Lock className="size-3.5 flex-none" aria-hidden="true" />
                                                    <span className="truncate">{step.label}</span>
                                                </div>
                                            ),
                                        )}
                                    </div>
                                </div>
                            ))}
                        </div>
                    </Card>
                )}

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
