import { createInertiaApp, router, type ResolvedComponent } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';

import { showToast, Toaster } from '@/components/erp/Toaster';

// Halaman tanpa flash tidak membawa objek `flash` sama sekali, walaupun tipenya menyatakan selalu ada.
router.on('flash', (event) => showToast(event.detail.flash?.toast));

createInertiaApp({
    title: (title) => (title ? `${title} · ERP ARAMU` : 'ERP ARAMU'),
    resolve: (name) => {
        const pages = import.meta.glob<{ default: ResolvedComponent }>('./pages/**/*.tsx', { eager: true });
        return pages[`./pages/${name}.tsx`];
    },
    setup({ el, App, props }) {
        createRoot(el).render(
            <>
                <App {...props} />
                <Toaster initial={props.initialPage.flash?.toast} />
            </>,
        );
    },
    progress: { color: 'var(--color-hutan-500)' },
});
