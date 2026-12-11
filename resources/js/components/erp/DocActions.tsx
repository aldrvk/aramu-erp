import { router } from '@inertiajs/react';
import { Lock } from 'lucide-react';
import { useState } from 'react';

import { Button } from '@/components/ui/button';
import { useCan } from '@/lib/permissions';
import type { DocAction } from '@/types';

/**
 * Bar aksi dokumen. Aksi tanpa izin tetap tampil dalam keadaan terkunci beserta peran yang berwenang,
 * supaya user tahu siapa yang harus mengerjakannya. Aksi yang ditolak aturan dokumen terkunci dengan alasannya.
 */
export function DocActions({ actions }: { actions: DocAction[] }) {
    const can = useCan();
    const [running, setRunning] = useState<string | null>(null);

    if (actions.length === 0) return null;

    const run = (action: DocAction) =>
        router.visit(action.url, {
            method: action.method ?? 'post',
            preserveScroll: true,
            onStart: () => setRunning(action.key),
            onFinish: () => setRunning(null),
        });

    return (
        <div className="flex flex-wrap items-start gap-x-2.5 gap-y-3 rounded-[10px] border border-garis bg-muka p-3.5">
            {actions.map((a) => {
                const permitted = can(a.permission);
                const allowed = permitted && !a.blockedReason;
                const note = !permitted ? a.lockedHint : (a.blockedReason ?? a.hint);
                return (
                    <span key={a.key} className="inline-flex flex-col gap-[5px]">
                        <Button variant={allowed ? a.variant : 'default'} disabled={!allowed || running !== null} onClick={() => run(a)}>
                            {!allowed && <Lock className="size-[15px]" aria-hidden="true" />}
                            {running === a.key ? 'Memproses...' : a.label}
                        </Button>
                        {note && <span className="text-[11.5px] text-redup">{note}</span>}
                    </span>
                );
            })}
        </div>
    );
}
