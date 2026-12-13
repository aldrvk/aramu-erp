import { Link, router, usePage } from '@inertiajs/react';
import { ChevronRight, LogOut, Menu, Search, X } from 'lucide-react';
import { useEffect, useState } from 'react';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

import { Avatar } from './Logo';

type Props = { crumbs: string[]; menuOpen: boolean; onMenu: () => void };
type SearchResult = { no: string; label: string; status: string; href: string };

export function AppHeader({ crumbs, menuOpen, onMenu }: Props) {
    const user = usePage().props.auth?.user;
    const [query, setQuery] = useState('');
    const [results, setResults] = useState<SearchResult[]>([]);
    const [open, setOpen] = useState(false);

    useEffect(() => {
        const trimmed = query.trim();
        if (trimmed.length < 2) {
            return;
        }

        const timer = setTimeout(async () => {
            try {
                const res = await fetch(`/search?q=${encodeURIComponent(trimmed)}`, { headers: { Accept: 'application/json' } });
                if (res.ok) {
                    const json = (await res.json()) as { results: SearchResult[] };
                    setResults(json.results);
                    setOpen(true);
                }
            } catch {
                setResults([]);
            }
        }, 250);

        return () => clearTimeout(timer);
    }, [query]);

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
                <div className="relative hidden w-[220px] sm:block">
                    <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-redup" aria-hidden="true" />
                    <Input
                        type="search"
                        aria-label="Cari nomor dokumen"
                        placeholder="Cari nomor dokumen..."
                        className="h-9 pl-8 text-[13px]"
                        value={query}
                        onChange={(e) => {
                            const val = e.target.value;
                            setQuery(val);
                            if (val.trim().length < 2) {
                                setResults([]);
                                setOpen(false);
                            }
                        }}
                        onFocus={() => results.length > 0 && setOpen(true)}
                        onBlur={() => setTimeout(() => setOpen(false), 150)}
                    />
                    {open && query.trim().length >= 2 && (
                        <div className="absolute right-0 left-0 z-50 mt-1 overflow-hidden rounded-lg border border-garis bg-muka shadow-md">
                            {results.map((r) => (
                                <Link
                                    key={`${r.href}-${r.no}`}
                                    href={r.href}
                                    onClick={() => {
                                        setOpen(false);
                                        setQuery('');
                                    }}
                                    className="block border-b border-garis/60 px-3 py-2 text-[13px] last:border-b-0 hover:bg-pucuk-25"
                                >
                                    <span className="code block font-semibold">{r.no}</span>
                                    <span className="block text-[12px] text-redup">
                                        {r.label} · {r.status}
                                    </span>
                                </Link>
                            ))}
                            {results.length === 0 && <p className="px-3 py-2 text-[12.5px] text-redup">Tidak ada dokumen cocok.</p>}
                        </div>
                    )}
                </div>
            )}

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
