import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { Avatar, Logo } from '@/components/erp/Logo';
import { Notice } from '@/components/erp/Notice';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

const LATER = ['MRP', 'Penelusuran bets & keluhan', 'SDM & penggajian'];

/** Kerangka halaman ERP: kepala dengan akun demo, sidebar per izin, dan area konten. */
export function AppLayout({ title, crumb, children }: { title: string; crumb?: string; children: ReactNode }) {
    const { auth, navigation } = usePage().props;
    const path = usePage().url.split('?')[0];
    const isActive = (href: string) => (href === '/' ? path === '/' : path === href || path.startsWith(href + '/'));
    // Di layar sempit menu dilipat supaya konten tidak terdorong ke bawah oleh 20 tautan.
    const [menuOpen, setMenuOpen] = useState(false);

    return (
        <div className="min-h-screen">
            <Head title={title} />
            <header className="flex flex-wrap items-center gap-x-5 gap-y-2 border-b border-line bg-surface px-4 py-2.5 md:px-5">
                <Link href="/" className="flex min-h-[44px] items-center gap-2.5 text-ink md:min-h-0">
                    <Logo />
                    <span className="font-bold">ERP ARAMU</span>
                </Link>
                <span className="hidden text-[13px] text-ink-soft sm:inline">/ {crumb ?? title}</span>
                <div className="flex-1" />
                <Badge tone="warn">Prototipe · data simulasi</Badge>
                {auth && (
                    <div className="flex items-center gap-2.5">
                        <Avatar initials={auth.user.initials} />
                        <span className="leading-tight">
                            <span className="block font-mono font-medium">{auth.user.user}</span>
                            <span className="block text-xs text-ink-soft">{auth.user.label}</span>
                        </span>
                    </div>
                )}
                <div className="flex gap-2">
                    <Button className="md:hidden" aria-expanded={menuOpen} aria-controls="main-menu" onClick={() => setMenuOpen((open) => !open)}>
                        {menuOpen ? 'Tutup menu' : 'Menu'}
                    </Button>
                    <Button onClick={() => router.post('/logout')}>Ganti peran</Button>
                </div>
            </header>

            <div className="md:flex">
                <nav
                    id="main-menu"
                    aria-label="Menu utama"
                    className={cn(
                        'border-b border-line bg-sidebar px-2.5 pt-3 pb-6 md:block md:min-h-[calc(100vh-62px)] md:w-60 md:shrink-0 md:border-r md:border-b-0',
                        !menuOpen && 'hidden',
                    )}
                >
                    <NavLink href="/" active={isActive('/')}>
                        Beranda
                    </NavLink>
                    {navigation.map((group) => (
                        <div key={group.title}>
                            <GroupLabel>{group.title}</GroupLabel>
                            {group.items.map((item) => (
                                <NavLink key={item.href} href={item.href} active={isActive(item.href)}>
                                    <span>{item.label}</span>
                                    {item.badge && (
                                        <span className="text-xs text-ink-soft" aria-label={`${item.badge} draf menunggu Anda`}>
                                            {item.badge}
                                        </span>
                                    )}
                                </NavLink>
                            ))}
                        </div>
                    ))}
                    <GroupLabel>Tahap lanjut (diusahakan)</GroupLabel>
                    {LATER.map((label) => (
                        <div key={label} className="flex min-h-9 items-center justify-between gap-2 px-3 py-1.5 text-[#6b756e]">
                            <span>{label}</span>
                            <Badge tone="outline">Sprint 3</Badge>
                        </div>
                    ))}
                </nav>

                <div className="min-w-0 flex-1 px-4 pt-6 pb-12 md:px-7">
                    <main>
                        <Notice />
                        {children}
                    </main>
                    <footer className="mt-9 text-xs text-ink-soft">
                        Prototipe tampilan ERP ARAMU · Enterprise Software Development, Teknologi Informasi USU · Semua nama pihak, harga, resep, dan hasil uji adalah data
                        simulasi.
                    </footer>
                </div>
            </div>
        </div>
    );
}

function GroupLabel({ children }: { children: ReactNode }) {
    return <div className="px-3 pt-4 pb-1 text-xs font-semibold text-[#5d6862]">{children}</div>;
}

function NavLink({ href, active, children }: { href: string; active: boolean; children: ReactNode }) {
    return (
        <Link
            href={href}
            aria-current={active ? 'page' : undefined}
            className={cn(
                'flex min-h-[44px] w-full items-center justify-between gap-2 rounded-[7px] px-3 py-1.5 text-left transition-colors duration-150 md:min-h-9',
                active ? 'bg-accent-soft font-semibold text-[#173d2b] hover:bg-[#d3eadb]' : 'text-[#2b352f] hover:bg-[#e9ece6]',
            )}
        >
            {children}
        </Link>
    );
}
