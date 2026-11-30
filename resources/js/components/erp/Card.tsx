import type { ComponentProps } from 'react';

import { cn } from '@/lib/utils';

export function Card({ className, ...props }: ComponentProps<'section'>) {
    return <section className={cn('rounded-[10px] border border-garis bg-muka p-[18px]', className)} {...props} />;
}

export function CardTitle({ className, ...props }: ComponentProps<'h2'>) {
    return <h2 className={cn('mb-3 text-[15px] font-semibold tracking-[-0.005em]', className)} {...props} />;
}
