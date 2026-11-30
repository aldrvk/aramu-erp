import { Check, CircleAlert, Info } from 'lucide-react';
import { useEffect, type ReactNode } from 'react';
import { Toaster as Sonner, toast } from 'sonner';

import type { ToastFlash } from '@/types';

/** Menampilkan hasil aksi dari server (Inertia flash `toast`). */
export function showToast(flash: ToastFlash | undefined) {
    if (!flash) return;
    if (flash.kind === 'success') toast.success('Berhasil', { description: flash.message });
    else if (flash.kind === 'error') toast.error('Tidak bisa dilanjutkan', { description: flash.message });
    else toast.info('Informasi', { description: flash.message });
}

const icon = (className: string, children: ReactNode) => (
    <span className={`inline-flex size-[26px] flex-none items-center justify-center rounded-full ${className}`} aria-hidden="true">
        {children}
    </span>
);

/** `initial` adalah flash di halaman pertama; ditampilkan setelah Sonner terpasang supaya tidak hilang. */
export function Toaster({ initial }: { initial?: ToastFlash }) {
    useEffect(() => showToast(initial), [initial]);

    return (
        <Sonner
            position="bottom-right"
            closeButton
            containerAriaLabel="Notifikasi"
            icons={{
                success: icon('bg-pucuk-50 text-hutan', <Check className="size-4" />),
                error: icon('bg-rosela-bg text-rosela', <CircleAlert className="size-4" />),
                info: icon('bg-biru-bg text-biru', <Info className="size-4" />),
            }}
            toastOptions={{
                unstyled: true,
                closeButtonAriaLabel: 'Tutup notifikasi',
                classNames: {
                    toast: 'flex w-[calc(100vw-48px)] max-w-[440px] items-start gap-3 rounded-[10px] border border-garis bg-muka py-3.5 pr-10 pl-4 text-[13.5px] text-tinta shadow-[0_16px_40px_rgb(23_63_38/0.18)]',
                    title: 'font-semibold',
                    description: 'mt-0.5 text-tinta-2',
                    closeButton:
                        'absolute top-2 right-2 inline-flex size-7 items-center justify-center rounded-md text-redup transition-colors duration-150 hover:bg-kanvas hover:text-tinta',
                },
            }}
        />
    );
}
