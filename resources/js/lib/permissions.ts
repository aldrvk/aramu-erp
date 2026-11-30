import { usePage } from '@inertiajs/react';

/** Izin user dari shared prop. Server tetap memeriksa ulang setiap aksi. */
export function useCan(): (permission: string) => boolean {
    const permissions = usePage().props.auth?.permissions ?? [];
    return (permission) => permissions.includes(permission);
}
