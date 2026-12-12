import {
    AlertCircle,
    Bot,
    ExternalLink,
    Loader2,
    RefreshCw,
    X,
} from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';
import { createPortal } from 'react-dom';

export const PEPEBOT_LEGACY_URL = 'https://pepebot.my.id/chat';
export const PEPEBOT_WHATSAPP_URL = 'https://wa.me/6285728054678';
const IFRAME_LOAD_TIMEOUT_MS = 25000;

function WhatsAppIcon({ className = 'h-4 w-4' }: { className?: string }) {
    return (
        <svg
            className={className}
            viewBox="0 0 24 24"
            fill="currentColor"
            aria-hidden="true"
        >
            <path d="M20.52 3.48A11.8 11.8 0 0 0 12.08 0C5.52 0 .18 5.34.18 11.9c0 2.1.55 4.16 1.6 5.97L.08 24l6.28-1.65a11.9 11.9 0 0 0 5.7 1.45h.01c6.56 0 11.9-5.34 11.9-11.9 0-3.18-1.24-6.17-3.45-8.42ZM12.07 21.8a9.9 9.9 0 0 1-5.05-1.39l-.36-.21-3.73.98.99-3.64-.24-.37a9.85 9.85 0 0 1-1.52-5.27c0-5.47 4.45-9.92 9.92-9.92 2.65 0 5.14 1.03 7.01 2.91a9.85 9.85 0 0 1 2.9 7.01c0 5.47-4.45 9.92-9.92 9.92Zm5.44-7.43c-.3-.15-1.77-.87-2.04-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.47-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.14-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.03-.52-.07-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.49s1.07 2.89 1.22 3.09c.15.2 2.1 3.21 5.08 4.5.71.31 1.26.5 1.69.64.71.23 1.36.2 1.87.12.57-.08 1.77-.72 2.02-1.42.25-.7.25-1.3.17-1.42-.07-.13-.27-.2-.57-.35Z" />
        </svg>
    );
}

interface PepeBotModalProps {
    isOpen: boolean;
    onClose: () => void;
}

export default function PepeBotModal({ isOpen, onClose }: PepeBotModalProps) {
    const titleId = useId();
    const subtitleId = useId();
    const closeButtonRef = useRef<HTMLButtonElement | null>(null);
    const previousFocusRef = useRef<HTMLElement | null>(null);
    const [loadState, setLoadState] = useState<'loading' | 'loaded' | 'error'>(
        'loading',
    );
    const [reloadCount, setReloadCount] = useState(0);

    // Timeout fallback if the external application fails to fire onLoad.
    useEffect(() => {
        if (loadState !== 'loading') {
            return;
        }

        const timeoutId = window.setTimeout(() => {
            setLoadState((current) =>
                current === 'loading' ? 'error' : current,
            );
        }, IFRAME_LOAD_TIMEOUT_MS);

        return () => window.clearTimeout(timeoutId);
    }, [loadState, reloadCount]);

    // Manage body scroll lock, Escape handling, and focus restoration while open.
    useEffect(() => {
        if (!isOpen) {
            return;
        }

        previousFocusRef.current =
            document.activeElement instanceof HTMLElement
                ? document.activeElement
                : null;

        const previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        const frameId = window.requestAnimationFrame(() => {
            closeButtonRef.current?.focus();
        });

        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                onClose();
            }
        };

        window.addEventListener('keydown', handleKeyDown);

        return () => {
            window.cancelAnimationFrame(frameId);
            window.removeEventListener('keydown', handleKeyDown);
            document.body.style.overflow = previousOverflow;

            const previousFocus = previousFocusRef.current;
            if (previousFocus && previousFocus.isConnected) {
                window.requestAnimationFrame(() => {
                    previousFocus.focus();
                });
            }
        };
    }, [isOpen, onClose]);

    const handleRetry = () => {
        setLoadState('loading');
        setReloadCount((count) => count + 1);
    };

    if (typeof document === 'undefined') {
        return null;
    }

    return createPortal(
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby={titleId}
            aria-describedby={subtitleId}
            aria-hidden={!isOpen}
            inert={!isOpen ? true : undefined}
            className={`fixed inset-0 flex items-center justify-center p-0 transition-opacity duration-200 sm:p-4 lg:p-6 ${
                isOpen
                    ? 'pointer-events-auto visible z-[100] opacity-100'
                    : 'pointer-events-none invisible z-[-1] opacity-0'
            }`}
        >
            {/* Backdrop */}
            <div
                aria-hidden="true"
                onClick={onClose}
                className="fixed inset-0 bg-[#0B1736]/65 backdrop-blur-xs"
            />

            {/* Modal Container */}
            <div className="relative z-10 flex h-dvh w-full max-w-[1440px] flex-col overflow-hidden bg-white shadow-2xl sm:h-[92vh] sm:w-[94vw] sm:rounded-2xl sm:border sm:border-slate-200/80 lg:h-[90vh] lg:w-[92vw]">
                {/* Header */}
                <header className="flex shrink-0 items-center justify-between gap-2 border-b border-slate-200 bg-white px-3 py-2.5 sm:gap-3 sm:px-5 sm:py-3.5">
                    <div className="flex min-w-0 flex-1 items-center gap-2.5 sm:gap-3">
                        <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-[#2750B4] text-white shadow-xs sm:h-9 sm:w-9">
                            <Bot className="h-4.5 w-4.5 sm:h-5 sm:w-5" />
                        </div>
                        <div className="min-w-0">
                            <h2
                                id={titleId}
                                className="truncate text-sm font-bold tracking-tight text-[#0F1D3D] sm:text-base"
                            >
                                PepeBot
                            </h2>
                            <p
                                id={subtitleId}
                                className="truncate text-[11px] font-medium text-slate-500 sm:text-xs"
                            >
                                Village Information Chatbot
                            </p>
                        </div>
                    </div>

                    <div className="flex shrink-0 items-center gap-2">
                        <a
                            href={PEPEBOT_WHATSAPP_URL}
                            target="_blank"
                            rel="noopener noreferrer"
                            title="Hubungi petugas desa melalui WhatsApp."
                            aria-label="Hubungi petugas desa melalui WhatsApp."
                            className="inline-flex h-10 items-center gap-2 rounded-lg bg-[#16A34A] px-3.5 text-xs font-semibold text-white shadow-xs transition-colors duration-200 hover:bg-[#15803D] focus-visible:ring-2 focus-visible:ring-[#16A34A] focus-visible:ring-offset-2 focus-visible:outline-none sm:h-[42px] sm:px-4 sm:text-[13px]"
                        >
                            <WhatsAppIcon className="h-4 w-4 shrink-0" />
                            <span>
                                <span className="hidden min-[430px]:inline">
                                    Hubungi via{' '}
                                </span>
                                WhatsApp
                            </span>
                        </a>

                        <button
                            ref={closeButtonRef}
                            type="button"
                            onClick={onClose}
                            aria-label="Tutup jendela PepeBot"
                            className="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition-colors hover:border-slate-300 hover:bg-slate-100 hover:text-[#0F1D3D] focus-visible:ring-2 focus-visible:ring-[#2750B4] focus-visible:outline-none sm:h-[42px] sm:w-[42px]"
                        >
                            <X className="h-4.5 w-4.5" />
                        </button>
                    </div>
                </header>

                {/* Embedded Application Area */}
                <div className="relative min-h-0 flex-1 overflow-hidden bg-[#F4F7FF]">
                    {loadState === 'loading' && (
                        <div className="absolute inset-0 z-10 flex flex-col items-center justify-center gap-3 bg-[#F4F7FF] px-6 text-center">
                            <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-[#E8EEFC] text-[#2750B4]">
                                <Loader2 className="h-6 w-6 animate-spin" />
                            </div>
                            <div>
                                <p className="text-sm font-semibold text-[#0F1D3D]">
                                    Memuat PepeBot...
                                </p>
                                <p className="mt-1 text-xs text-slate-500">
                                    Menghubungkan ke layanan asisten informasi
                                    Desa Pepe.
                                </p>
                            </div>
                        </div>
                    )}

                    {loadState === 'error' ? (
                        <div className="flex h-full flex-col items-center justify-center px-6 py-10 text-center">
                            <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-50 text-amber-600">
                                <AlertCircle className="h-6 w-6" />
                            </div>
                            <h3 className="mt-4 text-base font-bold text-[#0F1D3D]">
                                PepeBot belum dapat dimuat di jendela ini
                            </h3>
                            <p className="mt-2 max-w-md text-xs leading-relaxed text-slate-600 sm:text-sm">
                                Koneksi ke aplikasi PepeBot sedang mengalami
                                kendala atau dibatasi oleh jaringan Anda.
                                Silakan coba muat ulang atau buka langsung di
                                tab baru.
                            </p>
                            <div className="mt-6 flex flex-wrap items-center justify-center gap-3">
                                <a
                                    href={PEPEBOT_LEGACY_URL}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="inline-flex items-center gap-2 rounded-lg bg-[#2750B4] px-4 py-2.5 text-xs font-semibold text-white transition-colors hover:bg-[#1E3F91] sm:text-sm"
                                >
                                    <span>Buka PepeBot di Tab Baru</span>
                                    <ExternalLink className="h-4 w-4" />
                                </a>
                                <button
                                    type="button"
                                    onClick={handleRetry}
                                    className="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50 sm:text-sm"
                                >
                                    <RefreshCw className="h-4 w-4" />
                                    <span>Coba Muat Ulang</span>
                                </button>
                            </div>
                        </div>
                    ) : (
                        <iframe
                            key={reloadCount}
                            src={PEPEBOT_LEGACY_URL}
                            title="PepeBot — Village Information Chatbot"
                            className="block h-full w-full border-0"
                            onLoad={() => setLoadState('loaded')}
                            onError={() => setLoadState('error')}
                        />
                    )}
                </div>
            </div>
        </div>,
        document.body,
    );
}
