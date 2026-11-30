export function Logo({ size = 30 }: { size?: number }) {
    return (
        <svg width={size} height={size} viewBox="0 0 40 40" aria-hidden="true">
            <rect width="40" height="40" rx="10" fill="#2f6b4f" />
            <path d="M12 27c0-8 6-14 16-15-1 10-7 16-15 16" fill="none" stroke="#fff" strokeWidth="2.3" strokeLinecap="round" strokeLinejoin="round" />
            <path d="M13 27l8-8" stroke="#fff" strokeWidth="2.3" strokeLinecap="round" />
        </svg>
    );
}

export function Avatar({ initials }: { initials: string }) {
    return (
        <span className="inline-flex size-9 flex-none items-center justify-center rounded-full bg-accent-soft text-[13px] font-semibold text-final-fg" aria-hidden="true">
            {initials}
        </span>
    );
}
