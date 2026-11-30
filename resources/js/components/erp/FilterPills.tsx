import { cn } from '@/lib/utils';

type Option<V extends string> = { value: V; label: string };

export function FilterPills<V extends string>({ options, value, onChange, label }: { options: Option<V>[]; value: V; onChange: (v: V) => void; label: string }) {
    return (
        <div role="group" aria-label={label} className="flex flex-wrap gap-2">
            {options.map((o) => (
                <button
                    key={o.value}
                    type="button"
                    aria-pressed={o.value === value}
                    onClick={() => onChange(o.value)}
                    className={cn(
                        'min-h-[44px] rounded-full border px-3 py-1 transition-colors duration-150 md:min-h-8',
                        o.value === value ? 'border-ink bg-ink text-white hover:bg-[#2b352f]' : 'border-[#d5dbd3] bg-surface text-[#2b352f] hover:bg-hover',
                    )}
                >
                    {o.label}
                </button>
            ))}
        </div>
    );
}
