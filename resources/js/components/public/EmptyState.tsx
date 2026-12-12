import type { LucideIcon } from 'lucide-react';
import { SearchX } from 'lucide-react';

interface EmptyStateProps {
    title: string;
    description?: string;
    icon?: LucideIcon;
    actionLabel?: string;
    onAction?: () => void;
    className?: string;
}

export default function EmptyState({
    title,
    description,
    icon: Icon = SearchX,
    actionLabel,
    onAction,
    className = '',
}: EmptyStateProps) {
    return (
        <div
            className={`flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 bg-[#F7F8FA]/80 px-6 py-12 text-center ${className}`}
        >
            <div className="flex h-12 w-12 items-center justify-center rounded-full bg-[#EAF0FF] text-[#2750B4]">
                <Icon className="h-6 w-6" />
            </div>

            <h3 className="mt-4 text-base font-bold text-[#1B2434]">{title}</h3>

            {description && (
                <p className="mt-1.5 max-w-md text-sm leading-relaxed text-slate-600">
                    {description}
                </p>
            )}

            {actionLabel && onAction && (
                <button
                    type="button"
                    onClick={onAction}
                    className="mt-5 inline-flex items-center justify-center rounded-md bg-[#2750B4] px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-[#1E3F91]"
                >
                    {actionLabel}
                </button>
            )}
        </div>
    );
}
