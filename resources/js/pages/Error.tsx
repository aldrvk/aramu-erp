import { Head, Link, usePage } from '@inertiajs/react';

import { Button } from '@/components/ui/button';
import { AppLayout } from '@/layouts/AppLayout';

const COPY: Record<number, { title: string; next: string }> = {
    403: { title: 'Peran ini tidak punya akses', next: 'Kembali ke halaman sebelumnya, atau ganti peran dari pojok kanan atas kalau tugas ini milik peran lain.' },
    404: { title: 'Halaman tidak ditemukan', next: 'Alamatnya mungkin salah ketik atau dokumennya tidak ada di data simulasi. Buka lagi dari menu di samping.' },
    409: { title: 'Aksi ini tidak berlaku untuk status dokumen sekarang', next: 'Muat ulang dokumen untuk melihat status terbarunya, lalu pilih aksi yang tersedia di bar aksi.' },
    419: { title: 'Sesi halaman sudah kedaluwarsa', next: 'Muat ulang halaman, lalu ulangi langkah terakhir.' },
    500: { title: 'Server gagal memproses permintaan', next: 'Coba lagi sebentar. Kalau terulang, catat langkah yang dilakukan dan periksa storage/logs/laravel.log.' },
    503: { title: 'Aplikasi sedang dalam pemeliharaan', next: 'Coba buka lagi beberapa menit lagi.' },
};

export default function ErrorPage({ status, reason }: { status: number; reason: string }) {
    const signedIn = usePage().props.auth !== null;
    const copy = COPY[status] ?? COPY[500];

    const body = (
        <div className="max-w-[640px]">
            <p className="code text-ink-soft">HTTP {status}</p>
            <h1 className="mt-1 text-2xl font-bold tracking-tight">{copy.title}</h1>
            {reason && <p className="mt-3 rounded-lg bg-subtle px-3 py-2.5">{reason}</p>}
            <p className="mt-3 text-ink-soft">{copy.next}</p>
            <div className="mt-5 flex flex-wrap gap-3">
                <Button variant="primary" onClick={() => window.history.back()}>
                    Kembali ke halaman sebelumnya
                </Button>
                <Button asChild>
                    <Link href={signedIn ? '/' : '/login'}>{signedIn ? 'Buka Beranda' : 'Pilih peran'}</Link>
                </Button>
            </div>
        </div>
    );

    if (signedIn) {
        return (
            <AppLayout title={copy.title} crumb={`Galat ${status}`}>
                {body}
            </AppLayout>
        );
    }

    return (
        <main className="mx-auto max-w-[1120px] px-6 pt-16 pb-16">
            <Head title={copy.title} />
            {body}
        </main>
    );
}
