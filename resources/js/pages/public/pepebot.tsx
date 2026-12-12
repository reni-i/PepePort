import { Head, Link, useHttp } from '@inertiajs/react';
import {
    ArrowRight,
    Bot,
    CalendarDays,
    FileText,
    Info,
    Landmark,
    Loader2,
    MessageSquare,
    Newspaper,
    RotateCcw,
    Send,
    Store,
    User,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useEffect, useRef, useState } from 'react';
import { SubpageHeader } from '@/components/public';
import { PublicSection } from '@/layouts/public-layout';
import { home, profilDesa } from '@/routes';
import { index as beritaIndex } from '@/routes/berita';
import { index as kegiatanIndex } from '@/routes/kegiatan';
import { index as layananIndex } from '@/routes/layanan';
import { ask as pepebotAsk } from '@/routes/pepebot';
import { index as umkmIndex } from '@/routes/umkm';

interface PepeBotSource {
    title: string;
    url: string;
    category: string;
    is_sample: boolean;
}

interface PepeBotApiResponse {
    success: boolean;
    answer: string;
    sources: PepeBotSource[];
    mode: 'ai' | 'retrieval' | 'fallback';
}

interface ChatMessage {
    id: string;
    sender: 'user' | 'bot';
    text: string;
    timestamp: string;
    sources?: PepeBotSource[];
    mode?: 'ai' | 'retrieval' | 'fallback' | 'error';
}

const quickQuestions = [
    'Apa saja 16 kelompok layanan di Desa Pepe?',
    'Bagaimana cara mengurus KK, KTP, atau Akta Kelahiran lewat PLAVON?',
    'Surat apa saja yang diurus langsung di Kantor Desa Pepe?',
    'Di mana alamat Kantor Desa Pepe dan kontak resminya?',
    'Bagaimana status berita, kegiatan, dan katalog UMKM Desa Pepe?',
];

const infoSources = [
    {
        title: 'Profil Desa',
        description:
            'Identitas resmi, alamat kantor, kontak, dan status verifikasi data profil Desa Pepe.',
        href: profilDesa(),
        icon: Landmark,
    },
    {
        title: 'Layanan Desa & Adminduk',
        description:
            'Katalog 9 layanan Kantor Desa Pepe dan 7 kelompok Adminduk mandiri melalui PLAVON Sidoarjo.',
        href: layananIndex(),
        icon: FileText,
    },
    {
        title: 'Berita dan Pengumuman',
        description: 'Kumpulan kabar dan pengumuman portal Desa Pepe.',
        href: beritaIndex(),
        icon: Newspaper,
    },
    {
        title: 'Kegiatan Desa',
        description:
            'Agenda mendatang, kalender kegiatan bulanan, dan dokumentasi program.',
        href: kegiatanIndex(),
        icon: CalendarDays,
    },
    {
        title: 'Katalog UMKM',
        description: 'Direktori usaha dan produk lokal warga Desa Pepe.',
        href: umkmIndex(),
        icon: Store,
    },
];

function formatCurrentTime(): string {
    return new Date().toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
    });
}

export default function PepeBotPage() {
    const [messages, setMessages] = useState<ChatMessage[]>([]);
    const [inputText, setInputText] = useState('');

    const messagesEndRef = useRef<HTMLDivElement | null>(null);
    const messageIdCounter = useRef(0);

    const http = useHttp<
        {
            message: string;
            history: Array<{ role: 'user' | 'bot'; content: string }>;
        },
        PepeBotApiResponse
    >({
        message: '',
        history: [],
    });

    useEffect(() => {
        if (messages.length === 0 && !http.processing) {
            return;
        }

        messagesEndRef.current?.scrollIntoView({ behavior: 'smooth' });
    }, [messages, http.processing]);

    useEffect(() => {
        return () => {
            http.cancel();
        };
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    const nextId = () => {
        messageIdCounter.current += 1;
        return `msg-${messageIdCounter.current}`;
    };

    const appendBotMessage = (
        text: string,
        mode: 'ai' | 'retrieval' | 'fallback' | 'error',
        sources?: PepeBotSource[],
    ) => {
        setMessages((prev) => [
            ...prev,
            {
                id: nextId(),
                sender: 'bot',
                text,
                timestamp: formatCurrentTime(),
                mode,
                sources,
            },
        ]);
    };

    const sendMessage = (rawMessage: string) => {
        const trimmed = rawMessage.trim();
        if (trimmed === '' || http.processing) {
            return;
        }

        const recentHistory = messages.slice(-8).map((item) => ({
            role: item.sender,
            content: item.text.slice(0, 1000),
        }));

        const userMsg: ChatMessage = {
            id: nextId(),
            sender: 'user',
            text: trimmed,
            timestamp: formatCurrentTime(),
        };

        setMessages((prev) => [...prev, userMsg]);
        setInputText('');

        http.transform(() => ({
            message: trimmed,
            history: recentHistory,
        }));

        void http.post(pepebotAsk.url(), {
            onSuccess: (response) => {
                if (response && response.answer) {
                    appendBotMessage(
                        response.answer,
                        response.mode,
                        response.sources,
                    );
                }
            },
            onError: (errors) => {
                const validationMessage =
                    typeof errors.message === 'string'
                        ? errors.message
                        : 'Pertanyaan tidak dapat diproses. Pastikan format pertanyaan valid.';
                appendBotMessage(validationMessage, 'error');
            },
            onHttpException: (httpResponse) => {
                if (httpResponse.status === 429) {
                    appendBotMessage(
                        'Terlalu banyak pertanyaan dikirim dalam waktu singkat. Silakan tunggu sekitar satu menit sebelum mencoba lagi.',
                        'error',
                    );
                    return false;
                }

                appendBotMessage(
                    'Terjadi kendala saat menghubungi layanan PepeBot. Silakan coba kembali beberapa saat lagi.',
                    'error',
                );
                return false;
            },
            onNetworkError: () => {
                appendBotMessage(
                    'Koneksi ke server terputus. Periksa jaringan Anda lalu coba kirim ulang pertanyaan.',
                    'error',
                );
                return false;
            },
        });
    };

    const handleFormSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        sendMessage(inputText);
    };

    const handleResetChat = () => {
        http.cancel();
        setMessages([]);
        setInputText('');
    };

    return (
        <>
            <Head title="PepeBot — Asisten Digital Desa Pepe" />

            <SubpageHeader
                breadcrumbs={[
                    { label: 'Beranda', href: home() },
                    { label: 'PepeBot' },
                ]}
                variant="assistant"
                label="ASISTEN INFORMASI PORTAL"
                title="PepeBot — Asisten Digital Desa Pepe"
                description="Asisten digital yang membantu warga menemukan panduan 16 kelompok layanan, informasi profil resmi Desa Pepe, kegiatan, dan potensi UMKM."
            >
                <div className="inline-flex items-center gap-2 rounded-lg border border-[#2750B4]/20 bg-white/95 px-3.5 py-2 text-xs font-semibold text-[#0F1D3D] shadow-xs">
                    <span className="flex h-6 w-6 items-center justify-center rounded-md bg-[#2750B4] text-white">
                        <Bot className="h-3.5 w-3.5" />
                    </span>
                    <span>Terhubung ke Basis Pengetahuan Portal &amp; AI</span>
                </div>
            </SubpageHeader>

            <PublicSection tone="white" bordered={false}>
                <div className="grid grid-cols-1 items-start gap-8 lg:grid-cols-12">
                    {/* Area Percakapan Utama (8 kolom) */}
                    <div className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs lg:col-span-8">
                        {/* Header Bar Chatbot */}
                        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-[#F7F8FA] px-5 py-4">
                            <div className="flex items-center gap-3">
                                <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-[#2750B4] text-white">
                                    <Bot className="h-5 w-5" />
                                </div>
                                <div>
                                    <div className="flex flex-wrap items-center gap-2">
                                        <h2 className="text-sm font-bold text-[#1B2434] sm:text-base">
                                            PepeBot
                                        </h2>
                                        <span className="rounded bg-[#EAF0FF] px-2 py-0.5 text-[10px] font-semibold text-[#2750B4]">
                                            Backend Grounding
                                        </span>
                                    </div>
                                    <p className="text-xs text-slate-500">
                                        Asisten informasi portal (AI &amp;
                                        indeks pengetahuan lokal)
                                    </p>
                                </div>
                            </div>

                            <button
                                type="button"
                                onClick={handleResetChat}
                                disabled={
                                    messages.length === 0 && !http.processing
                                }
                                className="inline-flex items-center gap-1.5 rounded-md border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-[#1B2434] transition-colors hover:border-[#2750B4] hover:text-[#2750B4] disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <RotateCcw className="h-3.5 w-3.5" />
                                Percakapan Baru
                            </button>
                        </div>

                        {/* Area Pesan */}
                        <div className="h-[380px] space-y-5 overflow-y-auto bg-[#F7F8FA]/50 p-5 sm:h-[430px] sm:p-6">
                            {messages.length === 0 ? (
                                <div className="flex h-full flex-col items-center justify-center text-center">
                                    <div className="flex h-14 w-14 items-center justify-center rounded-2xl bg-[#EAF0FF] text-[#2750B4]">
                                        <MessageSquare className="h-7 w-7" />
                                    </div>
                                    <h3 className="mt-4 text-base font-bold text-[#1B2434] sm:text-lg">
                                        Selamat datang di PepeBot
                                    </h3>
                                    <p className="mt-2 max-w-md text-xs leading-relaxed text-slate-600 sm:text-sm">
                                        Pilih salah satu pertanyaan cepat di
                                        bawah atau ketik pertanyaan Anda.
                                        PepeBot akan menelusuri basis
                                        pengetahuan portal dan memberikan tautan
                                        ke halaman terkait.
                                    </p>
                                    <p className="mt-3 rounded-md border border-[#2750B4]/20 bg-[#EAF0FF]/60 px-3 py-1.5 text-[11px] font-medium text-[#2750B4]">
                                        Jawaban bersumber dari data
                                        terverifikasi portal (Profil Desa,
                                        Layanan, UMKM) dan basis pengetahuan
                                        resmi.
                                    </p>
                                </div>
                            ) : (
                                <>
                                    {messages.map((message) => {
                                        const isUser =
                                            message.sender === 'user';

                                        if (isUser) {
                                            return (
                                                <div
                                                    key={message.id}
                                                    className="flex items-end justify-end gap-2.5"
                                                >
                                                    <div className="max-w-[85%] min-w-0 sm:max-w-[75%]">
                                                        <div className="rounded-xl rounded-br-xs bg-[#2750B4] px-4 py-3 text-xs leading-relaxed break-words text-white sm:text-sm">
                                                            {message.text}
                                                        </div>
                                                        <p className="mt-1 text-right text-[10px] text-slate-400">
                                                            Anda •{' '}
                                                            {message.timestamp}
                                                        </p>
                                                    </div>
                                                    <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#0F1D3D] text-white">
                                                        <User className="h-4 w-4" />
                                                    </div>
                                                </div>
                                            );
                                        }

                                        const badgeLabel =
                                            message.mode === 'ai'
                                                ? 'Asisten AI'
                                                : message.mode === 'retrieval'
                                                  ? 'Pencarian Portal'
                                                  : message.mode === 'error'
                                                    ? 'Gangguan'
                                                    : 'Belum Tersedia';

                                        return (
                                            <div
                                                key={message.id}
                                                className="flex items-start gap-2.5"
                                            >
                                                <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#EAF0FF] text-[#2750B4]">
                                                    <Bot className="h-4 w-4" />
                                                </div>
                                                <div className="max-w-[88%] min-w-0 sm:max-w-[80%]">
                                                    <div className="rounded-xl rounded-tl-xs border border-slate-200 bg-white p-4 shadow-2xs">
                                                        <div className="mb-1.5 flex items-center gap-2">
                                                            <span className="text-[11px] font-bold text-[#1B2434]">
                                                                PepeBot
                                                            </span>
                                                            <span className="rounded bg-[#F7F8FA] px-2 py-0.5 text-[10px] font-medium text-slate-500">
                                                                {badgeLabel}
                                                            </span>
                                                        </div>
                                                        <p className="text-xs leading-relaxed break-words text-slate-700 sm:text-sm">
                                                            {message.text}
                                                        </p>

                                                        {message.sources &&
                                                            message.sources
                                                                .length > 0 && (
                                                                <div className="mt-3 space-y-2 border-t border-slate-100 pt-3">
                                                                    <p className="text-[10px] font-semibold tracking-wider text-slate-400 uppercase">
                                                                        Rujukan
                                                                        Halaman
                                                                    </p>
                                                                    <div className="flex flex-wrap gap-2">
                                                                        {message.sources.map(
                                                                            (
                                                                                source,
                                                                            ) => (
                                                                                <Link
                                                                                    key={`${source.url}-${source.title}`}
                                                                                    href={
                                                                                        source.url
                                                                                    }
                                                                                    className="inline-flex items-center gap-1.5 rounded-md bg-[#EAF0FF] px-3 py-1.5 text-xs font-semibold text-[#2750B4] transition-colors hover:bg-[#2750B4] hover:text-white"
                                                                                >
                                                                                    <span>
                                                                                        {
                                                                                            source.title
                                                                                        }
                                                                                    </span>
                                                                                    <ArrowRight className="h-3.5 w-3.5" />
                                                                                </Link>
                                                                            ),
                                                                        )}
                                                                    </div>
                                                                </div>
                                                            )}
                                                    </div>
                                                    <p className="mt-1 text-[10px] text-slate-400">
                                                        PepeBot •{' '}
                                                        {message.timestamp}
                                                    </p>
                                                </div>
                                            </div>
                                        );
                                    })}

                                    {http.processing && (
                                        <div className="flex items-center gap-2.5">
                                            <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#EAF0FF] text-[#2750B4]">
                                                <Bot className="h-4 w-4" />
                                            </div>
                                            <div className="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs text-slate-500">
                                                <Loader2 className="h-3.5 w-3.5 animate-spin text-[#2750B4]" />
                                                <span>
                                                    Menelusuri basis informasi
                                                    portal...
                                                </span>
                                            </div>
                                        </div>
                                    )}
                                </>
                            )}
                            <div ref={messagesEndRef} />
                        </div>

                        {/* Pertanyaan Cepat */}
                        <div className="border-t border-slate-200 bg-white px-5 py-3.5">
                            <p className="mb-2 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                                Pertanyaan Cepat
                            </p>
                            <div className="flex flex-wrap gap-2">
                                {quickQuestions.map((question) => (
                                    <button
                                        key={question}
                                        type="button"
                                        disabled={http.processing}
                                        onClick={() => sendMessage(question)}
                                        className="rounded-md border border-slate-200 bg-[#F7F8FA] px-3 py-1.5 text-left text-xs font-medium text-[#1B2434] transition-colors hover:border-[#2750B4] hover:bg-[#EAF0FF]/60 hover:text-[#2750B4] disabled:cursor-not-allowed disabled:opacity-50"
                                    >
                                        {question}
                                    </button>
                                ))}
                            </div>
                        </div>

                        {/* Input Pesan */}
                        <div className="border-t border-slate-200 bg-[#F7F8FA] p-4 sm:px-5">
                            <form
                                onSubmit={handleFormSubmit}
                                className="flex items-center gap-2.5"
                            >
                                <input
                                    type="text"
                                    value={inputText}
                                    onChange={(event) =>
                                        setInputText(event.target.value)
                                    }
                                    maxLength={2000}
                                    placeholder="Ketik pertanyaan Anda seputar portal Desa Pepe..."
                                    aria-label="Ketik pertanyaan untuk PepeBot"
                                    disabled={http.processing}
                                    className="w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-[#1B2434] placeholder:text-slate-400 focus:border-[#2750B4] focus:ring-2 focus:ring-[#2750B4]/15 focus:outline-none disabled:bg-slate-100"
                                />
                                <button
                                    type="submit"
                                    disabled={
                                        inputText.trim() === '' ||
                                        http.processing
                                    }
                                    className="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-lg bg-[#2750B4] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#1E3F91] disabled:cursor-not-allowed disabled:bg-slate-300"
                                >
                                    <Send className="h-4 w-4" />
                                    <span className="hidden sm:inline">
                                        Kirim
                                    </span>
                                </button>
                            </form>

                            <p className="mt-2.5 text-[11px] text-slate-500">
                                Riwayat percakapan hanya tersimpan sementara di
                                sesi halaman ini dan tidak disimpan ke database.
                            </p>
                        </div>
                    </div>

                    {/* Panel Informasi Sumber Data (4 kolom) */}
                    <aside className="space-y-6 lg:col-span-4">
                        <div className="rounded-xl border border-slate-200 bg-[#F7F8FA] p-6">
                            <h2 className="border-b border-slate-200 pb-3 text-base font-bold text-[#1B2434]">
                                Sumber Informasi Portal
                            </h2>
                            <p className="mt-3 text-xs leading-relaxed text-slate-600">
                                PepeBot menelusuri kategori informasi berikut di
                                dalam PepePort:
                            </p>

                            <div className="mt-4 divide-y divide-slate-200 border-t border-slate-200">
                                {infoSources.map((source) => {
                                    const Icon = source.icon;
                                    return (
                                        <Link
                                            key={source.title}
                                            href={source.href}
                                            className="group flex items-start gap-3 py-3.5 transition-colors hover:text-[#2750B4]"
                                        >
                                            <span className="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-white text-[#2750B4] shadow-2xs">
                                                <Icon className="h-4 w-4" />
                                            </span>
                                            <div className="min-w-0 flex-1">
                                                <p className="flex items-center justify-between text-xs font-bold text-[#1B2434] group-hover:text-[#2750B4]">
                                                    <span>{source.title}</span>
                                                    <ArrowRight className="h-3.5 w-3.5 opacity-60 transition-transform group-hover:translate-x-0.5" />
                                                </p>
                                                <p className="mt-0.5 text-[11px] leading-relaxed text-slate-500">
                                                    {source.description}
                                                </p>
                                            </div>
                                        </Link>
                                    );
                                })}
                            </div>
                        </div>

                        <div className="rounded-xl border border-[#2750B4]/20 bg-[#EAF0FF]/55 p-5">
                            <div className="flex items-start gap-3">
                                <Info className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                                <div>
                                    <h3 className="text-xs font-bold text-[#1B2434]">
                                        Status Basis Data &amp; AI
                                    </h3>
                                    <p className="mt-1.5 text-xs leading-relaxed text-slate-600">
                                        PepeBot mengambil konteks langsung dari
                                        profil resmi Desa Pepe serta katalog 16
                                        kelompok layanan di database portal.
                                        Informasi yang belum terverifikasi
                                        perangkat desa tetap ditandai secara
                                        terbuka.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </aside>
                </div>
            </PublicSection>
        </>
    );
}
