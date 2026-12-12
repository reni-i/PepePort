import { Info } from 'lucide-react';

interface PlaceholderNoticeProps {
    title?: string;
    message: string;
    variant?: 'inline' | 'banner' | 'badge';
    className?: string;
}

export default function PlaceholderNotice({
    title,
    message,
    variant = 'inline',
    className = '',
}: PlaceholderNoticeProps) {
    if (variant === 'badge') {
        return (
            <span
                className={`inline-flex items-center gap-1.5 rounded-md border border-slate-200 bg-[#F7F8FA] px-3 py-1 text-[11px] font-medium text-slate-600 ${className}`}
            >
                <Info className="h-3.5 w-3.5 shrink-0 text-[#2750B4]" />
                <span>{message}</span>
            </span>
        );
    }

    if (variant === 'banner') {
        return (
            <div
                className={`flex items-start gap-3 rounded-lg border border-[#2750B4]/20 bg-[#EAF0FF]/60 p-4 ${className}`}
            >
                <Info className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                <div>
                    {title && (
                        <p className="text-xs font-semibold text-[#1B2434]">
                            {title}
                        </p>
                    )}
                    <p
                        className={`text-xs leading-relaxed text-slate-600 ${
                            title ? 'mt-1' : ''
                        }`}
                    >
                        {message}
                    </p>
                </div>
            </div>
        );
    }

    return (
        <div
            className={`border-l-2 border-[#2750B4] bg-[#F7F8FA] p-4 ${className}`}
        >
            <div className="flex items-start gap-3">
                <Info className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                <div>
                    {title && (
                        <p className="text-xs font-semibold tracking-wide text-[#1B2434] uppercase">
                            {title}
                        </p>
                    )}
                    <p
                        className={`text-xs leading-relaxed text-slate-600 ${
                            title ? 'mt-1' : ''
                        }`}
                    >
                        {message}
                    </p>
                </div>
            </div>
        </div>
    );
}
