import { cva, type VariantProps } from 'class-variance-authority';
import type { ComponentProps } from 'react';

import { cn } from '@/lib/utils';

const badgeVariants = cva('inline-block justify-self-start whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold', {
    variants: {
        tone: {
            draft: 'bg-draft-bg text-draft-fg',
            final: 'bg-final-bg text-final-fg',
            danger: 'bg-danger-bg text-danger-fg',
            warn: 'bg-warn-bg text-warn-fg',
            expiring: 'bg-[#fde5cf] text-[#7d3500]',
            outline: 'border border-dashed border-[#b9c2b7] bg-surface text-[#47524b]',
        },
    },
    defaultVariants: { tone: 'draft' },
});

export function Badge({ className, tone, ...props }: ComponentProps<'span'> & VariantProps<typeof badgeVariants>) {
    return <span className={cn(badgeVariants({ tone }), className)} {...props} />;
}
