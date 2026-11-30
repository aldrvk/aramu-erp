import { Slot } from '@radix-ui/react-slot';
import { cva, type VariantProps } from 'class-variance-authority';
import type { ComponentProps } from 'react';

import { cn } from '@/lib/utils';

const buttonVariants = cva(
    'inline-flex min-h-[44px] items-center justify-center gap-2 rounded-lg border px-3.5 text-[13.5px] font-semibold whitespace-nowrap transition-colors duration-150 active:translate-y-px disabled:border-garis disabled:bg-kanvas disabled:text-redup disabled:active:translate-y-0 md:min-h-[38px]',
    {
        variants: {
            variant: {
                default: 'border-garis-2 bg-muka text-tinta hover:border-redup/40 hover:bg-kanvas',
                primary: 'border-hutan bg-hutan text-white hover:border-hutan-600 hover:bg-hutan-600',
                danger: 'border-rosela/30 bg-muka text-rosela hover:border-rosela hover:bg-rosela-bg',
                link: 'border-0 bg-transparent px-0 text-hutan-500 underline-offset-[3px] hover:text-hutan hover:underline md:min-h-0',
            },
            size: {
                default: '',
                wide: 'min-h-[44px] w-full text-[14.5px] md:min-h-[44px]',
                icon: 'w-[44px] px-0 text-tinta-2 md:w-[38px]',
            },
        },
        defaultVariants: { variant: 'default', size: 'default' },
    },
);

export function Button({
    className,
    variant,
    size,
    asChild = false,
    ...props
}: ComponentProps<'button'> & VariantProps<typeof buttonVariants> & { asChild?: boolean }) {
    const Comp = asChild ? Slot : 'button';
    return <Comp className={cn(buttonVariants({ variant, size }), className)} {...props} />;
}
