import { date } from '@/lib/format';

import { Card, CardTitle } from './Card';

export type AuditEntry = { label: string; date: string | null; user: string };

export function AuditTrail({ entries }: { entries: AuditEntry[] }) {
    return (
        <Card>
            <CardTitle>Jejak audit</CardTitle>
            <ul className="flex flex-col gap-1.5 text-[13px]">
                {entries.map((e) => (
                    <li key={e.label} className="flex justify-between gap-3">
                        <span>{e.date ? `${e.label} ${date(e.date)}` : e.label}</span>
                        <span className="font-mono text-ink-soft">{e.user}</span>
                    </li>
                ))}
            </ul>
        </Card>
    );
}
