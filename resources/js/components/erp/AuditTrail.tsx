import { date } from '@/lib/format';

import { Card, CardTitle } from './Card';

export type AuditEntry = { label: string; date: string | null; user: string };

export function AuditTrail({ entries }: { entries: AuditEntry[] }) {
    return (
        <Card>
            <CardTitle>Jejak audit</CardTitle>
            <ul className="flex flex-col gap-2.5 text-[13px]">
                {entries.map((e) => (
                    <li key={e.label} className="flex items-start gap-2.5">
                        <span className="mt-1.5 size-2 flex-none rounded-full bg-hutan-500" aria-hidden="true" />
                        <span className="min-w-0 flex-1">{e.date ? `${e.label} ${date(e.date)}` : e.label}</span>
                        <span className="code text-redup">{e.user}</span>
                    </li>
                ))}
            </ul>
        </Card>
    );
}
