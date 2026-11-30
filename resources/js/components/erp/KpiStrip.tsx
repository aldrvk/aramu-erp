import { qty, rupiah } from '@/lib/format';
import type { Tile } from '@/types';

/** Satu kartu dibagi garis vertikal, maksimal empat angka. */
export function KpiStrip({ tiles }: { tiles: Tile[] }) {
    if (tiles.length === 0) return null;

    return (
        <dl className="grid grid-cols-[repeat(auto-fit,minmax(min(220px,100%),1fr))] overflow-hidden rounded-[10px] border border-garis bg-muka">
            {tiles.map((t) => (
                <div key={t.label} className="border-b border-garis px-5 py-4 last:border-b-0 sm:border-r sm:border-b-0 sm:last:border-r-0">
                    <dt className="text-[12.5px] font-semibold text-redup">{t.label}</dt>
                    <dd className="mt-1 text-[26px] leading-tight font-bold tracking-[-0.02em] tabular-nums">{t.kind === 'money' ? rupiah(t.value) : qty(t.value)}</dd>
                    {t.note && <dd className="mt-0.5 text-xs text-redup">{t.note}</dd>}
                </div>
            ))}
        </dl>
    );
}
