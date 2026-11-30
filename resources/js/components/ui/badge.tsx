import { cva, type VariantProps } from 'class-variance-authority';
import type { ComponentProps } from 'react';

import { cn } from '@/lib/utils';

// Badge status selalu punya titik dan teks, supaya status tidak dibaca dari warna saja.
const badgeVariants = cva(
    'inline-flex h-[22px] items-center gap-1.5 justify-self-start rounded-full px-[9px] text-xs font-semibold whitespace-nowrap before:size-1.5 before:flex-none before:rounded-full before:bg-current',
    {
        variants: {
            tone: {
                draft: 'bg-abu-bg text-tinta-2',
                final: 'bg-pucuk-50 text-hutan',
                danger: 'bg-rosela-bg text-rosela',
                warn: 'bg-kunyit-bg text-kunyit',
                expiring: 'bg-bata-bg text-bata',
                outline: 'border border-dashed border-garis-2 bg-transparent text-redup before:hidden',
            },
        },
        defaultVariants: { tone: 'draft' },
    },
);

export function Badge({ className, tone, ...props }: ComponentProps<'span'> & VariantProps<typeof badgeVariants>) {
    return <span className={cn(badgeVariants({ tone }), className)} {...props} />;
}
