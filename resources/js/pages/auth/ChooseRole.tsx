import { Head, router } from '@inertiajs/react';

import { Avatar, Logo } from '@/components/erp/Logo';
import type { RoleProfile } from '@/types';

type RoleCard = RoleProfile & { menuCount: number };

export default function ChooseRole({ roles }: { roles: RoleCard[] }) {
    return (
        <div className="mx-auto max-w-[1120px] px-6 pt-12 pb-16">
            <Head title="Masuk" />
            <header className="flex items-center gap-3">
                <Logo size={40} />
                <div>
                    <div className="text-lg font-bold">ERP ARAMU</div>
                    <div className="text-[13px] text-ink-soft">PT Kebaikan Alam Indonesia · prototipe localhost dengan data simulasi</div>
                </div>
            </header>

            <main>
                <h1 className="mt-10 mb-2.5 text-[34px] leading-tight font-bold tracking-tight">Masuk sebagai siapa?</h1>
                <p className="mb-7 max-w-[660px] text-[15px] leading-relaxed text-ink-soft">
                    Setiap akun demo mewakili satu peran. Menu, tombol, dan data yang tampil mengikuti hak akses peran itu. Pilih satu peran, lalu ganti kapan saja dari pojok
                    kanan atas untuk membandingkan.
                </p>

                <div className="grid grid-cols-[repeat(auto-fill,minmax(250px,1fr))] gap-3.5">
                    {roles.map((r) => (
                        <button
                            key={r.key}
                            type="button"
                            onClick={() => router.post('/login', { role: r.key })}
                            className="block w-full rounded-xl border border-[#dfe4dd] bg-surface p-[18px] text-left transition-colors duration-150 hover:border-accent hover:bg-[#f6faf7]"
                        >
                            <span className="flex items-center gap-3">
                                <Avatar initials={r.initials} />
                                <span>
                                    <span className="block text-[15px] font-semibold">{r.label}</span>
                                    <span className="block code text-ink-soft">{r.user}</span>
                                </span>
                            </span>
                            <span className="mt-3 block leading-normal text-draft-fg">{r.description}</span>
                            <span className="mt-3 block text-xs text-ink-soft">{r.menuCount} menu terlihat</span>
                        </button>
                    ))}
                </div>
            </main>

            <footer className="mt-7 max-w-[760px] text-[12.5px] leading-relaxed text-ink-soft">
                Delapan peran ini adalah rancangan awal dari Blueprint Teknis. Nama jabatan dan pembagian tugas akan disesuaikan dengan struktur PT Kebaikan Alam Indonesia
                setelah divalidasi bersama mitra. Nama pemasok, pelanggan, harga, resep, dan hasil QC di prototipe ini adalah contoh, bukan data perusahaan.
            </footer>
        </div>
    );
}
