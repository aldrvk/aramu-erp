import { router } from '@inertiajs/react';
import { useState } from 'react';

import { Button } from '@/components/ui/button';
import { useCan } from '@/lib/permissions';
import type { DocAction } from '@/types';

/**
 * Bar aksi dokumen. Aksi tanpa izin tetap tampil dalam keadaan terkunci beserta peran yang berwenang,
 * supaya user tahu siapa yang harus mengerjakannya.
 */
export function DocActions({ actions }: { actions: DocAction[] }) {
    const can = useCan();
    const [running, setRunning] = useState<string | null>(null);

    if (actions.length === 0) return null;

    const run = (action: DocAction) =>
        router.post(action.url, {}, { preserveScroll: true, onStart: () => setRunning(action.key), onFinish: () => setRunning(null) });

    return (
        <div className="rounded-xl border border-line bg-surface p-3.5">
            <div className="flex flex-wrap items-start gap-3">
                {actions.map((a) => {
                    const allowed = can(a.permission);
                    return (
                        <span key={a.key} className="inline-flex flex-col gap-1">
                            <Button variant={allowed ? a.variant : 'default'} disabled={!allowed || running !== null} onClick={() => run(a)}>
                                {running === a.key ? 'Memproses...' : a.label}
                            </Button>
                            <span className="text-[11.5px] text-ink-soft">{allowed ? a.hint : a.lockedHint}</span>
                        </span>
                    );
                })}
            </div>
            {/* Aksi baru menulis data setelah Kernel dokumen (M2); sampai itu server hanya memeriksa izin dan status. */}
            <p className="mt-3 border-t border-line-soft pt-2.5 text-[12.5px] text-ink-soft">
                Mode simulasi: server memeriksa izin dan status dokumen, lalu menjelaskan hasilnya. Data belum berubah.
            </p>
        </div>
    );
}
