import { Link, usePage } from '@inertiajs/react';

import { DataTable } from '@/components/erp/DataTable';
import { StatTiles } from '@/components/erp/StatTiles';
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
            <div className="flex max-w-[1180px] flex-col gap-5">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">Selamat datang, {user?.label}</h1>
                    <p className="mt-1.5 text-ink-soft">{intro}</p>
                </div>

                <StatTiles tiles={tiles} />

                <div className="flex flex-wrap items-start gap-5">
                    <section className="min-w-0 flex-[3_1_460px]">
                        <h2 className="mb-3 text-[15px] font-semibold">Menunggu tindakan Anda ({tasks.length})</h2>
                        <TaskList tasks={tasks} empty={noTaskText} />
                        {waiting.length > 0 && (
                            <>
                                <h2 className="mt-5 mb-3 text-[15px] font-semibold">Draf Anda yang menunggu persetujuan</h2>
                                <TaskList tasks={waiting} />
                            </>
                        )}
                    </section>

                    <section className="min-w-0 flex-[2_1_340px]">
                        <h2 className="mb-3 text-[15px] font-semibold">Hak akses peran ini</h2>
                        <DataTable
                            minWidth={380}
                            rows={access}
                            rowKey={(r) => r.label}
                            empty="Tidak ada dokumen transaksi."
                            columns={[
                                { header: 'Dokumen', cell: (r) => r.label },
                                { header: 'Lihat', align: 'right', cell: () => <Mark on /> },
                                { header: 'Buat', align: 'right', cell: (r) => <Mark on={r.create} /> },
                                { header: 'Final', align: 'right', cell: (r) => <Mark on={r.submit} /> },
                                { header: 'Batal', align: 'right', cell: (r) => <Mark on={r.cancel} /> },
                            ]}
                        />
                        <p className="mt-2.5 text-[12.5px] text-ink-soft">
                            Buat = membuat dan mengubah draf. Final = submit, dokumen terkunci dan menulis ke buku besar atau stok. Batal = cancel dengan baris pembalik.
                        </p>
                    </section>
                </div>
            </div>
        </AppLayout>
    );
}

function Mark({ on }: { on: boolean }) {
    return <span className={cn('font-semibold', on ? 'text-pos' : 'text-ink-soft')}>{on ? 'Ya' : NONE}</span>;
}

function TaskList({ tasks, empty }: { tasks: Task[]; empty?: string }) {
    return (
        <div className="overflow-hidden rounded-[10px] border border-line bg-surface">
            {tasks.map((t) => (
                <Link
                    key={`${t.no}-${t.what}`}
                    href={t.href}
                    className="grid w-full grid-cols-[minmax(140px,auto)_1fr_auto] items-center gap-3 border-b border-line-soft px-3.5 py-2.5 text-left text-ink transition-colors duration-150 last:border-b-0 hover:bg-[#f3f8f4]"
                >
                    <span className="code font-semibold">{t.no}</span>
                    <span>
                        <span className="block">
                            {t.label} · {t.party}
                        </span>
                        <span className="block text-[12.5px] text-ink-soft">{t.what}</span>
                    </span>
                    <span className="font-medium text-accent">Buka</span>
                </Link>
            ))}
            {tasks.length === 0 && <div className="p-[18px] text-ink-soft">{empty}</div>}
        </div>
    );
}
