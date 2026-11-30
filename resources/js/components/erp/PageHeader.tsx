import type { ReactNode } from 'react';

export function PageHeader({ title, description, meta, actions }: { title: ReactNode; description?: ReactNode; meta?: ReactNode; actions?: ReactNode }) {
    return (
        <div className="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 className="text-2xl font-bold tracking-tight">{title}</h1>
                {description && <p className="mt-1.5 max-w-[760px] text-ink-soft">{description}</p>}
                {meta && <p className="mt-1.5 text-[12.5px] text-draft-fg">{meta}</p>}
            </div>
            {actions}
        </div>
    );
}
