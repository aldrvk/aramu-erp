import { usePage } from '@inertiajs/react';
import { useState } from 'react';

import { Button } from '@/components/ui/button';

/** Pesan satu kali dari server (Inertia flash), misalnya hasil simulasi aksi dokumen. */
export function Notice() {
    const flash = usePage().flash;
    const [dismissed, setDismissed] = useState<typeof flash | null>(null);

    if (!flash.notice || dismissed === flash) return null;

    return (
        <div role="status" className="mb-4 flex items-start justify-between gap-3 rounded-[10px] border border-[#c5d4ea] bg-info-bg px-3.5 py-3 text-info-fg">
            <span>{flash.notice}</span>
            <Button variant="link" onClick={() => setDismissed(flash)} aria-label="Tutup pesan">
                Tutup
            </Button>
        </div>
    );
}
