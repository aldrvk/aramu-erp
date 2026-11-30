import { cn } from '@/lib/utils';

type Option<V extends string> = { value: V; label: string };

/** Pilihan tampilan di halaman yang sama (saring, ganti panel). Bukan navigasi. */
export function Segmented<V extends string>({ options, value, onChange, label }: { options: Option<V>[]; value: V; onChange: (v: V) => void; label: string }) {
    return (
        <div role="group" aria-label={label} className="inline-flex max-w-full flex-wrap gap-0.5 self-start rounded-[9px] bg-abu-bg p-[3px]">
            {options.map((o) => (
                <button
                    key={o.value}
                    type="button"
                    aria-pressed={o.value === value}
                    onClick={() => onChange(o.value)}
                    className={cn(
                        'min-h-[44px] rounded-[7px] px-3 text-[13px] font-semibold transition-colors duration-150 md:min-h-8',
                        o.value === value ? 'bg-muka text-hutan shadow-xs' : 'text-tinta-2 hover:text-tinta',
                    )}
                >
                    {o.label}
                </button>
            ))}
        </div>
    );
}
