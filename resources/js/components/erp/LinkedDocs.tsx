import { Link } from '@inertiajs/react';

import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import type { FlowStep } from '@/types';

import { Card, CardTitle } from './Card';
import { DocStatusBadge } from './DocStatusBadge';

/** Panel "Alur dokumen": rantai dari dokumen akar sampai turunan, dengan dokumen ini disorot. */
export function LinkedDocs({ steps }: { steps: FlowStep[] }) {
    return (
        <Card>
            <CardTitle>Alur dokumen</CardTitle>
            <ol className="flex flex-col gap-2">
                {steps.map((s, i) => {
                    const body = (
                        <>
                            <span className="min-w-0">
                                <span className="block text-xs text-ink-soft">{s.typeLabel}</span>
                                <span className="block code font-medium">
                                    {s.kind === 'locked' ? 'Tidak ada akses' : s.kind === 'next' ? 'Belum dibuat' : s.no}
                                </span>
                            </span>
                            {s.status ? (
                                <DocStatusBadge status={s.status} />
                            ) : (
                                <Badge tone="outline">{s.kind === 'next' ? 'Berikutnya' : 'Terkunci'}</Badge>
                            )}
                        </>
                    );
                    const box = cn(
                        'flex w-full items-center justify-between gap-2.5 rounded-[9px] border px-3 py-2 text-left',
                        s.current ? 'border-accent bg-[#f1f8f3]' : 'border-line bg-surface',
                        s.href && 'transition-colors duration-150 hover:border-accent',
                    );

                    return (
                        <li key={i} style={{ marginLeft: s.depth * 14 }} aria-current={s.current ? 'page' : undefined}>
                            {s.href ? (
                                <Link href={s.href} className={box}>
                                    {body}
                                </Link>
                            ) : (
                                <div className={box}>{body}</div>
                            )}
                        </li>
                    );
                })}
            </ol>
        </Card>
    );
}
