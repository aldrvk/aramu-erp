import type { ComponentProps } from 'react';

import { cn } from '@/lib/utils';

const FIELD =
    'h-[44px] w-full rounded-lg border border-garis-2 bg-muka px-3 text-[14px] text-tinta transition-colors duration-150 hover:border-redup/60 focus:border-hutan-500 focus:ring-3 focus:ring-hutan-500/20 focus:outline-none aria-invalid:border-rosela md:h-[42px]';

export function Input({ className, ...props }: ComponentProps<'input'>) {
    return <input className={cn(FIELD, className)} {...props} />;
}

export function Select({ className, ...props }: ComponentProps<'select'>) {
    return <select className={cn(FIELD, 'pr-8', className)} {...props} />;
}

export function Label({ className, ...props }: ComponentProps<'label'>) {
    return <label className={cn('text-[13px] font-semibold text-tinta-2', className)} {...props} />;
}

export function FieldError({ id, message }: { id: string; message?: string }) {
    if (!message) return null;
    return (
        <p id={id} className="text-[12.5px] font-medium text-rosela">
            {message}
        </p>
    );
}
