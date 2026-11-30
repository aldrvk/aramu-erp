import { Head, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { AppHeader } from '@/components/erp/AppHeader';
import { AppSidebar } from '@/components/erp/AppSidebar';
import { cn } from '@/lib/utils';

const COLLAPSED_KEY = 'aramu.sidebar-collapsed';

/**
 * Kerangka halaman: sidebar per izin, header dengan breadcrumb dan akun, lalu konten.
 * Breadcrumb diturunkan dari menu yang aktif; `trail` menambah tingkat sesudahnya, misalnya nomor dokumen.
 */
export function AppLayout({ title, trail = [], children }: { title: string; trail?: string[]; children: ReactNode }) {
    const { navigation } = usePage().props;
    const path = usePage().url.split('?')[0];
    const isActive = (href: string) => (href === '/' ? path === '/' : path === href || path.startsWith(href + '/'));
    const [menuOpen, setMenuOpen] = useState(false);
    const [collapsed, setCollapsed] = useState(() => localStorage.getItem(COLLAPSED_KEY) === '1');

    const toggleCollapsed = () => {
        localStorage.setItem(COLLAPSED_KEY, collapsed ? '0' : '1');
        setCollapsed(!collapsed);
    };

    const match = navigation.flatMap((group) => group.items.map((item) => ({ group: group.title, item }))).find(({ item }) => isActive(item.href));
    const crumbs = match ? [match.group, match.item.label, ...trail] : [title, ...trail];

    // Urutan DOM header, menu, konten supaya di layar sempit menu terbuka tepat di bawah tombolnya.
    // Di layar lebar grid menaruh menu di kolom kiri setinggi layar.
    return (
        <div className="min-h-screen md:grid md:grid-cols-[auto_minmax(0,1fr)] md:grid-rows-[auto_1fr]">
            <Head title={title} />
            <div className="md:col-start-2">
                <AppHeader crumbs={crumbs} menuOpen={menuOpen} onMenu={() => setMenuOpen((open) => !open)} />
            </div>
            <nav
                id="main-menu"
                aria-label="Menu utama"
                className={cn(
                    'bg-hutan [scrollbar-color:var(--color-hutan-600)_transparent] [scrollbar-width:thin] md:sticky md:top-0 md:col-start-1 md:row-span-2 md:row-start-1 md:block md:h-screen md:overflow-y-auto',
                    collapsed ? 'md:w-[68px]' : 'md:w-64',
                    !menuOpen && 'hidden',
                )}
            >
                <AppSidebar collapsed={collapsed} onToggle={toggleCollapsed} isActive={isActive} />
            </nav>
            <main className="w-full max-w-[1320px] px-4 pt-7 pb-12 md:col-start-2 md:px-7">{children}</main>
        </div>
    );
}
