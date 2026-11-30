import { Head, Link, usePage } from '@inertiajs/react';

import { Button } from '@/components/ui/button';
import { AppLayout } from '@/layouts/AppLayout';

const COPY: Record<number, { title: string; next: string }> = {
    403: { title: 'Anda tidak memiliki akses ke halaman ini', next: 'Kembali ke halaman sebelumnya, atau minta akun dengan peran yang berwenang ke Admin Sistem.' },
    404: { title: 'Halaman tidak ditemukan', next: 'Alamatnya mungkin salah ketik atau dokumennya sudah tidak ada. Buka lagi dari menu di samping.' },
    409: { title: 'Aksi ini tidak berlaku untuk status dokumen sekarang', next: 'Muat ulang dokumen untuk melihat status terbarunya, lalu pilih aksi yang tersedia di bar aksi.' },
    419: { title: 'Sesi halaman sudah kedaluwarsa', next: 'Muat ulang halaman, lalu ulangi langkah terakhir.' },
    500: { title: 'Server gagal memproses permintaan', next: 'Coba lagi sebentar. Kalau terulang, catat langkah terakhir lalu laporkan ke Admin Sistem.' },
    503: { title: 'Aplikasi sedang dalam pemeliharaan', next: 'Coba buka lagi beberapa menit lagi.' },
};

export default function ErrorPage({ status, reason }: { status: number; reason: string }) {
    const signedIn = usePage().props.auth !== null;
    const copy = COPY[status] ?? COPY[500];

    const body = (
        <div className="max-w-[640px]">
            <h1 className="text-2xl leading-tight font-bold tracking-[-0.015em]">{copy.title}</h1>
            {reason && <p className="mt-3 rounded-lg border border-garis bg-muka px-3.5 py-[11px] text-tinta-2">{reason}</p>}
            <p className="mt-3 text-redup">{copy.next}</p>
            <div className="mt-5 flex flex-wrap gap-3">
                <Button variant="primary" onClick={() => window.history.back()}>
                    Kembali ke halaman sebelumnya
                </Button>
                <Button asChild>
                    <Link href={signedIn ? '/' : '/login'}>{signedIn ? 'Buka Beranda' : 'Masuk'}</Link>
                </Button>
            </div>
        </div>
    );

    if (signedIn) {
        return <AppLayout title={copy.title}>{body}</AppLayout>;
    }

    return (
        <main className="mx-auto max-w-[1120px] px-6 pt-16 pb-16">
            <Head title={copy.title} />
            {body}
        </main>
    );
}
