export interface FilterOption {
    value: string;
    label: string;
    count?: number;
}

interface FilterBarProps {
    options: FilterOption[];
    activeValue: string;
    onChange: (value: string) => void;
    ariaLabel?: string;
    className?: string;
}

export default function FilterBar({
    options,
    activeValue,
    onChange,
    ariaLabel = 'Filter kategori',
    className = '',
}: FilterBarProps) {
    return (
        <div
            role="tablist"
            aria-label={ariaLabel}
            className={`flex flex-wrap items-center gap-2 ${className}`}
        >
            {options.map((option) => {
                const isActive = option.value === activeValue;

                return (
                    <button
                        key={option.value}
                        type="button"
                        role="tab"
                        aria-selected={isActive}
                        onClick={() => onChange(option.value)}
                        className={`inline-flex items-center gap-2 rounded-md border px-3.5 py-2 text-xs font-semibold transition-colors ${
                            isActive
                                ? 'border-[#2750B4] bg-[#2750B4] text-white'
                                : 'border-slate-200 bg-white text-[#1B2434] hover:border-[#2750B4]/40 hover:bg-[#EAF0FF]/50 hover:text-[#2750B4]'
                        }`}
                    >
                        <span>{option.label}</span>
                        {typeof option.count === 'number' && (
                            <span
                                className={`rounded px-1.5 py-0.5 text-[10px] font-semibold ${
                                    isActive
                                        ? 'bg-white/20 text-white'
                                        : 'bg-[#F7F8FA] text-slate-500'
                                }`}
                            >
                                {option.count}
                            </span>
                        )}
                    </button>
                );
            })}
        </div>
    );
}
