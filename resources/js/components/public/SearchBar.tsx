import { Search, X } from 'lucide-react';
import type { FormEvent } from 'react';

interface SearchBarProps {
    value: string;
    onChange: (value: string) => void;
    onSubmit?: (value: string) => void;
    placeholder?: string;
    buttonLabel?: string;
    ariaLabel?: string;
    className?: string;
}

export default function SearchBar({
    value,
    onChange,
    onSubmit,
    placeholder = 'Cari informasi, layanan, berita, atau UMKM...',
    buttonLabel,
    ariaLabel = 'Kolom pencarian',
    className = '',
}: SearchBarProps) {
    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        onSubmit?.(value);
    };

    return (
        <form
            onSubmit={handleSubmit}
            role="search"
            className={`flex w-full items-center gap-2 ${className}`}
        >
            <div className="relative flex flex-1 items-center rounded-lg border border-slate-200 bg-white transition-all focus-within:border-[#2750B4] focus-within:ring-2 focus-within:ring-[#2750B4]/15">
                <Search
                    aria-hidden="true"
                    className="pointer-events-none ml-3.5 h-4 w-4 shrink-0 text-slate-400"
                />
                <input
                    type="search"
                    value={value}
                    onChange={(event) => onChange(event.target.value)}
                    placeholder={placeholder}
                    aria-label={ariaLabel}
                    className="w-full bg-transparent px-3 py-2.5 text-sm text-[#1B2434] placeholder:text-slate-400 focus:outline-none [&::-webkit-search-cancel-button]:hidden"
                />
                {value.length > 0 && (
                    <button
                        type="button"
                        onClick={() => onChange('')}
                        aria-label="Hapus kata kunci pencarian"
                        className="mr-2 rounded-md p-1 text-slate-400 transition-colors hover:bg-slate-100 hover:text-[#1B2434]"
                    >
                        <X className="h-4 w-4" />
                    </button>
                )}
            </div>

            {buttonLabel && (
                <button
                    type="submit"
                    className="inline-flex shrink-0 items-center justify-center rounded-lg bg-[#2750B4] px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#1E3F91]"
                >
                    {buttonLabel}
                </button>
            )}
        </form>
    );
}
