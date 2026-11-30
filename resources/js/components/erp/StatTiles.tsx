import { qty, rupiah } from '@/lib/format';
import type { Tile } from '@/types';

import { Card } from './Card';

export function StatTiles({ tiles }: { tiles: Tile[] }) {
    return (
        <div className="grid grid-cols-[repeat(auto-fill,minmax(210px,1fr))] gap-3.5">
            {tiles.map((t) => (
                <Card key={t.label}>
                    <div className="text-[12.5px] text-ink-soft">{t.label}</div>
                    <div className="mt-1.5 text-xl font-semibold tabular-nums">{t.kind === 'money' ? rupiah(t.value) : qty(t.value)}</div>
                    {t.note && <div className="mt-1 text-xs text-ink-soft">{t.note}</div>}
                </Card>
            ))}
        </div>
    );
}
