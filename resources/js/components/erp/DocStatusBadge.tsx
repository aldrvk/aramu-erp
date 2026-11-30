import { Badge } from '@/components/ui/badge';
import type { DocStatus } from '@/types';

const STATUS: Record<DocStatus, { label: string; tone: 'draft' | 'final' | 'danger' }> = {
    draft: { label: 'Draf', tone: 'draft' },
    submitted: { label: 'Final', tone: 'final' },
    cancelled: { label: 'Dibatalkan', tone: 'danger' },
};

export const statusLabel = (status: DocStatus) => STATUS[status].label;

export function DocStatusBadge({ status }: { status: DocStatus }) {
    return <Badge tone={STATUS[status].tone}>{STATUS[status].label}</Badge>;
}
