import { Link, router, usePage } from '@inertiajs/react';
import { ChevronRight, LogOut, Menu, X } from 'lucide-react';

import { Button } from '@/components/ui/button';

import { Avatar } from './Logo';

type Props = { crumbs: string[]; menuOpen: boolean; onMenu: () => void };

export function AppHeader({ crumbs, menuOpen, onMenu }: Props) {
    const user = usePage().props.auth?.user;

    return (
        <header className="flex min-h-[60px] flex-wrap items-center gap-x-4 gap-y-2 border-b border-garis bg-muka px-4 py-2.5 md:px-6">
            <Button size="icon" className="md:hidden" aria-expanded={menuOpen} aria-controls="main-menu" aria-label={menuOpen ? 'Tutup menu' : 'Buka menu'} onClick={onMenu}>
                {menuOpen ? <X className="size-[18px]" aria-hidden="true" /> : <Menu className="size-[18px]" aria-hidden="true" />}
            </Button>

            <nav aria-label="Lokasi halaman" className="min-w-0 flex-[1_1_160px]">
                <ol className="flex flex-wrap items-center gap-1.5 text-[13px] text-redup">
                    {crumbs.map((crumb, i) => {
                        const last = i === crumbs.length - 1;
                        return (
                            <li key={`${i}-${crumb}`} className="flex min-w-0 items-center gap-1.5">
                                {i > 0 && <ChevronRight className="size-[15px] flex-none text-garis-2" aria-hidden="true" />}
                                <span className={last ? 'truncate font-semibold text-tinta' : 'truncate'} aria-current={last ? 'page' : undefined}>
                                    {crumb}
                                </span>
                            </li>
                        );
                    })}
                </ol>
            </nav>

            {user && (
                <div className="flex items-center gap-2 sm:border-l sm:border-garis sm:pl-3.5">
                    <Link href="/profil" className="flex min-h-[44px] items-center gap-2.5 rounded-lg px-1.5 transition-colors duration-150 hover:bg-kanvas" title="Buka profil">
                        <Avatar initials={user.initials} />
                        <span className="block leading-[1.3]">
                            <span className="block text-[13.5px] font-semibold">{user.name}</span>
                            <span className="block text-xs text-redup">{user.roleLabel ?? 'Tanpa peran'}</span>
                        </span>
                    </Link>
                    <Button size="icon" aria-label="Keluar" title="Keluar" onClick={() => router.post('/logout')}>
                        <LogOut className="size-[18px]" aria-hidden="true" />
                    </Button>
                </div>
            )}
        </header>
    );
}
