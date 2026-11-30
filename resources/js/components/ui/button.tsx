import { Slot } from '@radix-ui/react-slot';
import { cva, type VariantProps } from 'class-variance-authority';
import type { ComponentProps } from 'react';

import { cn } from '@/lib/utils';

const buttonVariants = cva(
    'inline-flex min-h-[44px] items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border px-3.5 font-medium transition-colors duration-150 active:translate-y-px md:min-h-[38px] disabled:active:translate-y-0 disabled:cursor-not-allowed disabled:border-dashed disabled:border-line disabled:bg-[#f1f3ef] disabled:text-[#6b756e]',
    {
        variants: {
            variant: {
                default: 'border-line-strong bg-surface text-ink hover:bg-hover',
                primary: 'border-accent bg-accent text-white hover:bg-accent-hover',
                danger: 'border-[#e6bfb8] bg-surface text-danger-fg hover:bg-[#fbeeec]',
                link: 'border-0 bg-transparent px-1 text-accent underline-offset-2 hover:underline md:min-h-0 md:p-0',
            },
        },
        defaultVariants: { variant: 'default' },
    },
);

export function Button({
    className,
    variant,
    asChild = false,
    ...props
}: ComponentProps<'button'> & VariantProps<typeof buttonVariants> & { asChild?: boolean }) {
    const Comp = asChild ? Slot : 'button';
    return <Comp className={cn(buttonVariants({ variant }), className)} {...props} />;
}
