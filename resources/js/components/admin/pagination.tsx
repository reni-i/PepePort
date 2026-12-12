import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { cn } from '@/lib/utils';

export interface PaginationLinkItem {
    url: string | null;
    label: string;
    active: boolean;
}

interface PaginationProps {
    links: PaginationLinkItem[];
    from: number | null;
    to: number | null;
    total: number;
    itemLabel?: string;
}

function formatPaginationLabel(rawLabel: string): string {
    const cleaned = rawLabel
        .replace(/&laquo;/g, '')
        .replace(/&raquo;/g, '')
        .trim();

    if (cleaned.toLowerCase() === 'previous') {
        return 'Sebelumnya';
    }

    if (cleaned.toLowerCase() === 'next') {
        return 'Berikutnya';
    }

    return cleaned;
}

export function Pagination({
    links,
    from,
    to,
    total,
    itemLabel = 'entri',
}: PaginationProps) {
    if (total === 0) {
        return null;
    }

    const hasMultiplePages = links.length > 3;

    return (
        <div className="flex flex-col gap-3 border-t border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <p className="text-xs text-slate-500">
                Menampilkan{' '}
                <span className="font-semibold text-[#1B2434]">
                    {from ?? 0}–{to ?? 0}
                </span>{' '}
                dari{' '}
                <span className="font-semibold text-[#1B2434]">{total}</span>{' '}
                {itemLabel}
            </p>

            {hasMultiplePages && (
                <nav
                    aria-label="Navigasi halaman"
                    className="flex flex-wrap items-center gap-1.5"
                >
                    {links.map((link, index) => {
                        const isPrevious = link.label.includes('Previous');
                        const isNext = link.label.includes('Next');
                        const labelText = formatPaginationLabel(link.label);

                        if (link.url === null) {
                            return (
                                <span
                                    key={`${link.label}-${index}`}
                                    aria-disabled="true"
                                    className="inline-flex h-8 min-w-8 items-center justify-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2.5 text-xs font-medium text-slate-400 select-none"
                                >
                                    {isPrevious && (
                                        <ChevronLeft className="h-3.5 w-3.5" />
                                    )}
                                    <span>{labelText}</span>
                                    {isNext && (
                                        <ChevronRight className="h-3.5 w-3.5" />
                                    )}
                                </span>
                            );
                        }

                        return (
                            <Link
                                key={`${link.label}-${index}`}
                                href={link.url}
                                preserveScroll
                                preserveState
                                aria-current={link.active ? 'page' : undefined}
                                className={cn(
                                    'inline-flex h-8 min-w-8 items-center justify-center gap-1 rounded-lg border px-2.5 text-xs font-medium transition-colors',
                                    link.active
                                        ? 'border-[#2750B4] bg-[#2750B4] text-white shadow-2xs'
                                        : 'border-slate-200 bg-white text-[#1B2434] hover:border-[#2750B4]/40 hover:bg-[#EAF0FF]/60 hover:text-[#2750B4]',
                                )}
                            >
                                {isPrevious && (
                                    <ChevronLeft className="h-3.5 w-3.5" />
                                )}
                                <span>{labelText}</span>
                                {isNext && (
                                    <ChevronRight className="h-3.5 w-3.5" />
                                )}
                            </Link>
                        );
                    })}
                </nav>
            )}
        </div>
    );
}
