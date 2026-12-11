export type DocStatus = 'draft' | 'submitted' | 'cancelled';

export type UserProfile = {
    name: string;
    email: string;
    role: string | null;
    roleLabel: string | null;
    initials: string;
};

export type NavItem = { key: string; label: string; href: string; badge: number | null };
export type NavGroup = { title: string; items: NavItem[] };

export type ToastFlash = { kind: 'success' | 'error' | 'info'; message: string };

export type SharedProps = {
    auth: { user: UserProfile; permissions: string[] } | null;
    navigation: NavGroup[];
};

export type DebitCredit = { debit: number; credit: number; balanced: boolean };

export type Tile = { label: string; kind: 'money' | 'count'; value: number; note?: string };

export type DocTypeMeta = {
    key: string;
    label: string;
    indexUrl: string;
    description: string;
    partyLabel: string;
    fromSource: boolean;
    createdBy: string;
    submittedBy: string;
    cancelledBy: string;
};

export type DocValue =
    | { kind: 'money'; amount: number }
    | { kind: 'qty'; qty: number; unit: string; prefix?: string }
    | { kind: 'text'; text: string };

export type DocAction = {
    key: string;
    label: string;
    variant: 'default' | 'primary' | 'danger';
    permission: string;
    hint: string | null;
    lockedHint: string | null;
    blockedReason?: string | null;
    url: string;
    method?: 'get' | 'post';
};

export type FlowStep = {
    kind: 'doc' | 'locked' | 'next';
    typeLabel: string;
    no: string | null;
    status: DocStatus | null;
    href: string | null;
    depth: number;
    current: boolean;
};

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: SharedProps;
        flashDataType: { toast?: ToastFlash };
    }
}
