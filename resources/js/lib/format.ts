import type { DocValue } from '@/types';

/** Isi sel tanpa nilai. Tanda hubung biasa, karena em dash tidak dipakai di teks UI. */
export const NONE = '-';

const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

/** Rp 1.234.500, nilai negatif menjadi -Rp 1.234.500. */
export function rupiah(value: number): string {
    const abs = Math.round(Math.abs(value)).toLocaleString('id-ID');
    return value < 0 ? `-Rp ${abs}` : `Rp ${abs}`;
}

export function qty(value: number, unit?: string): string {
    const text = value.toLocaleString('id-ID', { maximumFractionDigits: 4 });
    return unit ? `${text} ${unit}` : text;
}

/** 2026-11-18 menjadi 18 Nov 2026. */
export function date(value: string | null | undefined): string {
    if (!value) return NONE;
    const [y, m, d] = value.split('-').map(Number);
    return `${d} ${MONTHS[m - 1]} ${y}`;
}

export function docValue(v: DocValue): string {
    if (v.kind === 'money') return rupiah(v.amount);
    if (v.kind === 'qty') return [v.prefix, qty(v.qty, v.unit)].filter(Boolean).join(' ');
    return v.text;
}
