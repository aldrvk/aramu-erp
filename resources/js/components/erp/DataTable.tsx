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
    const cellPad = dense ? 'px-3 py-2' : 'px-[18px] py-[11px]';

    return (
        <div className="overflow-x-auto rounded-[10px] border border-garis bg-muka">
            <table className="w-full border-collapse text-left text-[13.5px]" style={{ minWidth }}>
                <thead>
                    <tr className="border-b border-garis bg-muka-2">
                        {columns.map((col, i) => (
                            <th
                                key={i}
                                scope="col"
                                className={cn(
                                    cellPad,
                                    'text-[11.5px] font-semibold tracking-[0.05em] whitespace-nowrap text-redup uppercase',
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
                                className={cn('border-b border-garis/70 last:border-b-0', href && 'cursor-pointer transition-colors duration-150 hover:bg-pucuk-25')}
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
                            <td colSpan={columns.length} className="px-[18px] py-5 text-redup">
                                {empty ?? 'Belum ada data.'}
                            </td>
                        </tr>
                    )}
                </tbody>
                {footer && <tfoot className="border-t border-garis bg-muka-2 font-bold">{footer}</tfoot>}
            </table>
        </div>
    );
}
