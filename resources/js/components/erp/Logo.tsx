import { cn } from '@/lib/utils';

/** Wordmark ARAMU dalam Fraunces, satu dari dua tempat font display dipakai (lihat design-system bagian 3). */
export function Wordmark({ className, tagClassName }: { className?: string; tagClassName?: string }) {
    return (
        <span className="inline-flex items-center gap-2">
            <span className={cn('font-display font-bold tracking-[0.04em] text-pucuk', className)}>ARAMU</span>
            <span className={cn('text-[10px] font-bold tracking-[0.12em] text-hutan-redup', tagClassName)}>ERP</span>
        </span>
    );
}

export function Avatar({ initials, className }: { initials: string; className?: string }) {
    return (
        <span
            className={cn('inline-flex size-[34px] flex-none items-center justify-center rounded-full bg-pucuk text-xs font-bold tracking-[0.02em] text-hutan', className)}
            aria-hidden="true"
        >
            {initials}
        </span>
    );
}
