import { Link } from '@inertiajs/react';
import { Lock } from 'lucide-react';

import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import type { FlowStep } from '@/types';

import { Card, CardTitle } from './Card';
import { DocStatusBadge } from './DocStatusBadge';

/** Alur dokumen dari dokumen akar sampai turunan, dengan dokumen ini disorot. */
export function LinkedDocs({ steps }: { steps: FlowStep[] }) {
    return (
        <Card>
            <CardTitle>Alur dokumen</CardTitle>
            <ol className="flex flex-col gap-0.5">
                {steps.map((s, i) => {
                    const body = (
                        <>
                            <span
                                className={cn(
                                    'absolute top-1/2 left-[9px] -mt-1 size-2 rounded-full',
                                    s.current ? 'bg-hutan ring-3 ring-pucuk' : 'bg-garis-2',
                                )}
                                aria-hidden="true"
                            />
                            <span className="min-w-0">
                                <span className="block text-xs text-redup">{s.typeLabel}</span>
                                <span className={cn('flex items-center gap-1.5 code font-medium', s.kind !== 'doc' && 'text-redup')}>
                                    {s.kind === 'locked' && <Lock className="size-3" aria-hidden="true" />}
                                    {s.kind === 'locked' ? 'Tidak ada akses' : s.kind === 'next' ? 'Belum dibuat' : s.no}
                                </span>
                            </span>
                            {s.status ? <DocStatusBadge status={s.status} /> : s.kind === 'next' && <Badge tone="outline">Berikutnya</Badge>}
                        </>
                    );
                    const box = cn(
                        'relative flex w-full items-center justify-between gap-2.5 rounded-[7px] py-2 pr-2.5 pl-[26px] text-left',
                        s.current && 'bg-pucuk-25 ring-1 ring-pucuk ring-inset',
                        s.href && 'transition-colors duration-150 hover:bg-kanvas',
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
