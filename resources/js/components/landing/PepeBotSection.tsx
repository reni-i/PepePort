import { Link } from '@inertiajs/react';
import { ArrowRight, Bot, ChevronDown, ChevronUp } from 'lucide-react';
import { useState } from 'react';
import { index as pepebotIndex } from '@/routes/pepebot';

interface ChatPrompt {
    id: string;
    question: string;
    answer: string;
}

const samplePrompts: ChatPrompt[] = [
    {
        id: 'surat',
        question: 'Bagaimana alur pengurusan surat keterangan di Desa Pepe?',
        answer: 'Simulasi PepeBot: Warga dapat membaca informasi dan daftar persyaratan melalui menu Layanan di PepePort, lalu datang langsung ke Kantor Desa Pepe dengan membawa berkas yang dibutuhkan.',
    },
    {
        id: 'umkm',
        question: 'Di mana melihat direktori UMKM warga Desa Pepe?',
        answer: 'Simulasi PepeBot: Informasi produk dan profil usaha warga dapat ditelusuri langsung melalui menu UMKM pada portal PepePort.',
    },
    {
        id: 'berita',
        question: 'Di mana melihat pengumuman resmi kegiatan desa?',
        answer: 'Simulasi PepeBot: Pengumuman dan agenda kegiatan desa ditampilkan pada bagian Berita & Kegiatan di halaman utama serta halaman khusus Berita dan Kegiatan PepePort.',
    },
];

export default function PepeBotSection() {
    const [activePrompt, setActivePrompt] = useState<ChatPrompt>(
        samplePrompts[0],
    );
    const [showPreviewMobile, setShowPreviewMobile] = useState(false);

    return (
        <section
            id="pepebot"
            className="bg-[#0F1D3D] py-12 text-white sm:py-24"
        >
            <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div className="grid grid-cols-1 items-start gap-8 sm:gap-12 lg:grid-cols-12">
                    {/* Left Column: Editorial Intro & Prompt Selector */}
                    <div className="lg:col-span-6">
                        <p className="text-xs font-semibold tracking-[0.16em] text-[#93B4FF] uppercase">
                            Asisten Informasi Desa • Simulasi
                        </p>
                        <h2 className="mt-2.5 text-2xl leading-tight font-bold tracking-tight sm:mt-3 sm:text-4xl">
                            Tanya PepeBot seputar layanan dan informasi desa.
                        </h2>
                        <p className="mt-3 text-sm leading-relaxed text-slate-300 sm:mt-4 sm:text-base">
                            Dirancang untuk membantu warga menemukan jawaban
                            ringkas terkait prosedur layanan dan direktori
                            portal. Pilih salah satu contoh pertanyaan di bawah
                            untuk melihat simulasi respons.
                        </p>

                        <div
                            className={`mt-6 divide-y divide-white/15 border-y border-white/15 sm:mt-8 sm:block ${
                                showPreviewMobile ? 'block' : 'hidden'
                            }`}
                        >
                            {samplePrompts.map((prompt) => {
                                const isActive = activePrompt.id === prompt.id;
                                return (
                                    <button
                                        key={prompt.id}
                                        type="button"
                                        onClick={() => setActivePrompt(prompt)}
                                        className={`flex w-full items-center justify-between gap-4 py-3.5 text-left text-xs font-medium transition-colors sm:py-4 sm:text-sm ${
                                            isActive
                                                ? 'text-white'
                                                : 'text-slate-300 hover:text-white'
                                        }`}
                                    >
                                        <span className="flex items-center gap-3">
                                            <span
                                                className={`h-1.5 w-1.5 shrink-0 rounded-full ${
                                                    isActive
                                                        ? 'bg-[#93B4FF]'
                                                        : 'bg-white/25'
                                                }`}
                                            />
                                            {prompt.question}
                                        </span>
                                        <ArrowRight
                                            className={`h-4 w-4 shrink-0 transition-transform ${
                                                isActive
                                                    ? 'translate-x-0.5 text-[#93B4FF]'
                                                    : 'opacity-40'
                                            }`}
                                        />
                                    </button>
                                );
                            })}
                        </div>

                        <div className="mt-5 flex flex-col gap-2.5 sm:mt-7 sm:flex-row sm:items-center">
                            <Link
                                href={pepebotIndex()}
                                className="inline-flex w-full items-center justify-center gap-2 rounded-md bg-[#2750B4] px-5 py-3 text-xs font-semibold text-white transition-colors hover:bg-[#1E3F91] sm:w-auto sm:text-sm"
                            >
                                Buka Halaman PepeBot
                                <ArrowRight className="h-4 w-4" />
                            </Link>
                            <button
                                type="button"
                                onClick={() =>
                                    setShowPreviewMobile((prev) => !prev)
                                }
                                aria-expanded={showPreviewMobile}
                                className="inline-flex w-full items-center justify-center gap-1.5 rounded-md border border-white/25 bg-white/5 px-4 py-2.5 text-xs font-semibold text-slate-200 transition-colors hover:bg-white/10 sm:hidden"
                            >
                                <span>
                                    {showPreviewMobile
                                        ? 'Sembunyikan Simulasi Chat'
                                        : 'Lihat Contoh Tanya Jawab'}
                                </span>
                                {showPreviewMobile ? (
                                    <ChevronUp className="h-3.5 w-3.5" />
                                ) : (
                                    <ChevronDown className="h-3.5 w-3.5" />
                                )}
                            </button>
                        </div>
                    </div>

                    {/* Right Column: Clean High-Contrast Chat Panel */}
                    <div
                        className={`sm:block lg:col-span-6 lg:pl-6 ${
                            showPreviewMobile ? 'block' : 'hidden'
                        }`}
                    >
                        <div className="overflow-hidden rounded-lg border border-white/10 bg-white text-slate-900 shadow-xl">
                            <div className="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                                <div className="flex items-center gap-3">
                                    <div className="flex h-9 w-9 items-center justify-center rounded-md bg-[#2750B4] text-white">
                                        <Bot className="h-5 w-5" />
                                    </div>
                                    <div>
                                        <p className="text-sm font-bold text-[#0F1D3D]">
                                            PepeBot
                                        </p>
                                        <p className="text-[11px] font-medium text-slate-500">
                                            Pratinjau Asisten Virtual
                                        </p>
                                    </div>
                                </div>
                                <span className="border border-slate-200 bg-[#F7F8FA] px-2.5 py-1 text-[11px] font-medium text-slate-600">
                                    Simulasi UI
                                </span>
                            </div>

                            <div className="space-y-5 p-5 sm:p-6">
                                <div className="flex justify-end">
                                    <div className="max-w-[85%] rounded-lg bg-[#2750B4] px-4 py-3 text-xs leading-relaxed text-white sm:text-sm">
                                        {activePrompt.question}
                                    </div>
                                </div>

                                <div className="flex items-start gap-3">
                                    <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-[#EAF0FF] text-[#2750B4]">
                                        <Bot className="h-4 w-4" />
                                    </div>
                                    <div className="max-w-[85%] rounded-lg border border-slate-200 bg-[#F7F8FA] px-4 py-3 text-xs leading-relaxed text-slate-700 sm:text-sm">
                                        {activePrompt.answer}
                                    </div>
                                </div>
                            </div>

                            <div className="border-t border-slate-200 bg-[#F7F8FA] px-5 py-3 text-[11px] text-slate-500">
                                Keterangan: Respons di atas adalah simulasi
                                statis untuk pratinjau antarmuka.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    );
}
