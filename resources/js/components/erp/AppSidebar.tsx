import { Link, usePage } from '@inertiajs/react';
import {
    BookOpen,
    Calculator,
    ClipboardList,
    CreditCard,
    Factory,
    FileSpreadsheet,
    FileText,
    FlaskConical,
    GitBranch,
    History,
    House,
    Layers,
    LayoutGrid,
    PackageCheck,
    PanelLeftClose,
    PanelLeftOpen,
    ReceiptText,
    RotateCcw,
    ShieldCheck,
    ShoppingBag,
    SlidersHorizontal,
    Truck,
    UserCog,
    Wallet,
    type LucideIcon,
} from 'lucide-react';

import { cn } from '@/lib/utils';

import { Wordmark } from './Logo';

// Pemetaan ikon dari docs/design-system.md bagian 5. Kuncinya jenis dokumen atau halaman di config.
const ICONS: Record<string, LucideIcon> = {
    purchase_order: FileText,
    goods_receipt: PackageCheck,
    purchase_invoice: ReceiptText,
    supplier_payment: CreditCard,
    bom: FlaskConical,
    work_order: ClipboardList,
    production_entry: Factory,
    quality_check: ShieldCheck,
    sales_order: ShoppingBag,
    delivery_note: Truck,
    sales_invoice: FileSpreadsheet,
    customer_payment: Wallet,
    stock_adjustment: SlidersHorizontal,
    stock_report: Layers,
    ledger_report: BookOpen,
    master_data: LayoutGrid,
    users: UserCog,
    audit_log: History,
    mrp: Calculator,
    batch_trace: GitBranch,
    returns: RotateCcw,
};

const groupId = (title: string) => `nav-${title.toLowerCase().replace(/\W+/g, '-')}`;

type Props = { collapsed: boolean; onToggle: () => void; isActive: (href: string) => boolean };

export function AppSidebar({ collapsed, onToggle, isActive }: Props) {
    const { navigation } = usePage().props;

    return (
        <div className={cn('flex flex-col gap-0.5 px-3 pt-[18px] pb-6', collapsed && 'md:px-2')}>
            <div className={cn('mb-1.5 flex items-center justify-between gap-2 border-b border-pucuk/15 px-2.5 pb-[18px]', collapsed && 'md:justify-center md:px-0')}>
                <Link href="/" className={cn('rounded-md', collapsed && 'md:hidden')} aria-label="ARAMU ERP, ke Beranda">
                    <Wordmark className="text-[19px]" />
                </Link>
                <button
                    type="button"
                    onClick={onToggle}
                    aria-expanded={!collapsed}
                    aria-label={collapsed ? 'Lebarkan menu' : 'Ciutkan menu'}
                    title={collapsed ? 'Lebarkan menu' : 'Ciutkan menu'}
                    className="hidden size-8 items-center justify-center rounded-md text-hutan-teks transition-colors duration-150 hover:bg-pucuk/10 hover:text-white md:inline-flex"
                >
                    {collapsed ? <PanelLeftOpen className="size-[18px]" aria-hidden="true" /> : <PanelLeftClose className="size-[18px]" aria-hidden="true" />}
                </button>
            </div>

            <NavLink href="/" label="Beranda" icon={House} active={isActive('/')} collapsed={collapsed} />
            {navigation.map((group) => (
                <div key={group.title} role="group" aria-labelledby={groupId(group.title)}>
                    <div
                        id={groupId(group.title)}
                        className={cn(
                            'px-2.5 pt-4 pb-1.5 text-[11px] font-semibold tracking-[0.08em] text-hutan-redup uppercase',
                            collapsed && 'md:sr-only',
                        )}
                    >
                        {group.title}
                    </div>
                    {collapsed && <div className="mx-2 my-2 hidden border-t border-pucuk/15 md:block" aria-hidden="true" />}
                    {group.items.map((item) => (
                        <NavLink
                            key={item.href}
                            href={item.href}
                            label={item.label}
                            icon={ICONS[item.key] ?? FileText}
                            active={isActive(item.href)}
                            badge={item.badge}
                            collapsed={collapsed}
                        />
                    ))}
                </div>
            ))}
        </div>
    );
}

type NavLinkProps = { href: string; label: string; icon: LucideIcon; active: boolean; collapsed: boolean; badge?: number | null };

function NavLink({ href, label, icon: Icon, active, collapsed, badge }: NavLinkProps) {
    const waiting = badge ? `${badge} draf menunggu Anda` : null;

    return (
        <Link
            href={href}
            aria-current={active ? 'page' : undefined}
            title={collapsed ? [label, waiting].filter(Boolean).join(', ') : undefined}
            className={cn(
                'relative flex min-h-[44px] w-full items-center gap-2.5 rounded-[7px] px-2.5 py-[7px] text-[13.5px] font-medium transition-colors duration-150 md:min-h-9',
                active ? 'bg-pucuk font-semibold text-hutan' : 'text-hutan-teks hover:bg-pucuk/10 hover:text-white',
                collapsed && 'md:justify-center md:px-0',
            )}
        >
            <Icon className="size-[18px] flex-none" strokeWidth={1.7} aria-hidden="true" />
            <span className={cn('min-w-0 flex-1', collapsed && 'md:sr-only')}>{label}</span>
            {badge ? (
                <span
                    aria-label={waiting ?? undefined}
                    className={cn(
                        'inline-flex h-5 min-w-[22px] items-center justify-center rounded-full px-[7px] text-[11.5px] font-bold',
                        active ? 'bg-hutan text-pucuk' : 'bg-pucuk/15 text-pucuk',
                        collapsed && 'md:absolute md:top-0.5 md:right-0.5 md:h-4 md:min-w-4 md:px-1 md:text-[10px]',
                    )}
                >
                    {badge}
                </span>
            ) : null}
        </Link>
    );
}
