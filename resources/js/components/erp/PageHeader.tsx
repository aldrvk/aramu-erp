import type { ReactNode } from 'react';

type Props = { eyebrow?: string; title: ReactNode; description?: ReactNode; meta?: ReactNode; actions?: ReactNode };

/** Judul halaman. Deskripsi paling banyak satu kalimat (design-system aturan 0.4). */
export function PageHeader({ eyebrow, title, description, meta, actions }: Props) {
    return (
        <div className="flex flex-wrap items-end justify-between gap-3">
            <div className="min-w-0">
                {eyebrow && <p className="eyebrow mb-1">{eyebrow}</p>}
                <h1 className="text-2xl leading-tight font-bold tracking-[-0.015em]">{title}</h1>
                {description && <p className="mt-1.5 max-w-[760px] text-redup">{description}</p>}
                {meta && <p className="mt-1.5 text-[12.5px] text-tinta-2">{meta}</p>}
            </div>
            {actions}
        </div>
    );
}
