import { router } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { cn } from '@/lib/utils';

export type Column<T> = {
    header: ReactNode;
    cell: (row: T) => ReactNode;
    align?: 'left' | 'right';
    className?: string;
};

type Props<T> = {
    columns: Column<T>[];
    rows: T[];
    rowKey: (row: T) => string;
    /** Baris bisa diklik; tautan aksesibel tetap ditaruh di sel (biasanya nomor dokumen). */
    rowHref?: (row: T) => string | null;
    empty?: ReactNode;
    footer?: ReactNode;
    minWidth?: number;
    dense?: boolean;
};

export function DataTable<T>({ columns, rows, rowKey, rowHref, empty, footer, minWidth = 0, dense = false }: Props<T>) {
    const cellPad = dense ? 'px-3 py-2' : 'px-4 py-2.5';

    return (
        <div className="overflow-x-auto rounded-[10px] border border-line bg-surface">
            <table className="w-full border-collapse text-left" style={{ minWidth }}>
                <thead>
                    <tr className="border-b border-line bg-subtle">
                        {columns.map((col, i) => (
                            <th
                                key={i}
                                scope="col"
                                className={cn(
                                    cellPad,
                                    'text-xs font-semibold whitespace-nowrap text-[#47524b]',
                                    col.align === 'right' && 'text-right',
                                    col.className,
                                )}
                            >
                                {col.header}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {rows.map((row) => {
                        const href = rowHref?.(row) ?? null;
                        return (
                            <tr
                                key={rowKey(row)}
                                onClick={href ? () => router.visit(href) : undefined}
                                className={cn('border-b border-line-soft last:border-b-0', href && 'cursor-pointer hover:bg-[#f3f8f4]')}
                            >
                                {columns.map((col, i) => (
                                    <td
                                        key={i}
                                        className={cn(cellPad, 'align-middle', col.align === 'right' && 'text-right whitespace-nowrap tabular-nums', col.className)}
                                    >
                                        {col.cell(row)}
                                    </td>
                                ))}
                            </tr>
                        );
                    })}
                    {rows.length === 0 && (
                        <tr>
                            <td colSpan={columns.length} className="px-4 py-5 text-ink-soft">
                                {empty ?? 'Belum ada data.'}
                            </td>
                        </tr>
                    )}
                </tbody>
                {footer && <tfoot className="bg-subtle font-semibold">{footer}</tfoot>}
            </table>
        </div>
    );
}
