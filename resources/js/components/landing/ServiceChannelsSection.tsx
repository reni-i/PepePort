import { Link } from '@inertiajs/react';
import {
    ArrowRight,
    Building2,
    ChevronDown,
    ChevronUp,
    ExternalLink,
    Info,
    Smartphone,
} from 'lucide-react';
import { useState } from 'react';
import { index as layananIndex, show as layananShow } from '@/routes/layanan';

const PLAVON_URL = 'https://plavon.sidoarjokab.go.id/';

export default function ServiceChannelsSection() {
    const [showDetailsMobile, setShowDetailsMobile] = useState(false);

    return (
        <section
            id="kanal-layanan"
            className="border-b border-slate-200 bg-white py-12 sm:py-20"
        >
            <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div className="mx-auto max-w-2xl text-center">
                    <p className="text-xs font-semibold tracking-[0.16em] text-[#2750B4] uppercase">
                        Kanal Pengurusan Layanan
                    </p>
                    <h2 className="mt-2 text-2xl leading-tight font-bold tracking-tight text-[#0F1D3D] sm:mt-2.5 sm:text-3xl">
                        Ketahui Jalur Pengajuan Sebelum Mengurus Dokumen
                    </h2>
                    <p className="mt-2.5 text-sm leading-relaxed text-slate-600 sm:mt-3 sm:text-base">
                        Setiap kelompok layanan memiliki kanal pengurusan resmi
                        masing-masing agar warga tidak keliru saat menyiapkan
                        maupun mengajukan berkas.
                    </p>
                </div>

                <div className="mt-7 grid grid-cols-1 gap-3.5 sm:mt-10 sm:gap-6 lg:grid-cols-3">
                    {/* Jalur Kantor Desa Pepe */}
                    <div className="flex flex-col justify-between rounded-xl border border-slate-200 bg-[#F7F8FA] p-4 sm:p-6">
                        <div>
                            <div className="flex items-center gap-2.5">
                                <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#EAF0FF] text-[#2750B4] sm:h-9 sm:w-9">
                                    <Building2 className="h-4 w-4" />
                                </span>
                                <span className="text-xs font-semibold tracking-wider text-[#0F1D3D] uppercase">
                                    Kantor Desa Pepe
                                </span>
                            </div>
                            <h3 className="mt-3 text-base font-bold text-[#0F1D3D] sm:mt-4">
                                Layanan Administrasi Desa
                            </h3>
                            <p
                                className={`mt-1.5 text-xs leading-relaxed text-slate-600 sm:mt-2 sm:block sm:text-sm ${
                                    showDetailsMobile ? 'block' : 'hidden'
                                }`}
                            >
                                Layanan administrasi desa dilakukan langsung di
                                Kantor Desa Pepe. Warga cukup membaca daftar
                                syarat di PepePort lalu membawa berkas ke
                                petugas balai desa.
                            </p>
                        </div>

                        <div className="mt-3.5 border-t border-slate-200/80 pt-3 sm:mt-5 sm:pt-4">
                            <Link
                                href={`${layananIndex.url()}#kelompok-administrasi-desa`}
                                className="inline-flex items-center gap-1.5 text-xs font-semibold text-[#2750B4] transition-colors hover:text-[#0F1D3D]"
                            >
                                <span>Lihat Layanan Kantor Desa</span>
                                <ArrowRight className="h-3.5 w-3.5" />
                            </Link>
                        </div>
                    </div>

                    {/* Jalur PLAVON Sidoarjo */}
                    <div className="flex flex-col justify-between rounded-xl border border-[#2750B4]/20 bg-[#EAF0FF]/45 p-4 sm:p-6">
                        <div>
                            <div className="flex items-center gap-2.5">
                                <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#2750B4] text-white sm:h-9 sm:w-9">
                                    <ExternalLink className="h-4 w-4" />
                                </span>
                                <span className="text-xs font-semibold tracking-wider text-[#2750B4] uppercase">
                                    PLAVON Sidoarjo
                                </span>
                            </div>
                            <h3 className="mt-3 text-base font-bold text-[#0F1D3D] sm:mt-4">
                                Layanan Adminduk Disdukcapil
                            </h3>
                            <p
                                className={`mt-1.5 text-xs leading-relaxed text-slate-700 sm:mt-2 sm:block sm:text-sm ${
                                    showDetailsMobile ? 'block' : 'hidden'
                                }`}
                            >
                                Layanan administrasi kependudukan (Adminduk)
                                diajukan secara mandiri melalui portal resmi
                                PLAVON Sidoarjo dengan mengunggah foto dokumen
                                asli.
                            </p>
                        </div>

                        <div className="mt-3.5 border-t border-[#2750B4]/15 pt-3 sm:mt-5 sm:pt-4">
                            <a
                                href={PLAVON_URL}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex items-center gap-1.5 text-xs font-semibold text-[#2750B4] transition-colors hover:text-[#0F1D3D]"
                            >
                                <span>Buka PLAVON Sidoarjo</span>
                                <ExternalLink className="h-3.5 w-3.5" />
                            </a>
                        </div>
                    </div>

                    {/* Jalur Aplikasi Cek Bansos (DTSEN) */}
                    <div className="flex flex-col justify-between rounded-xl border border-slate-200 bg-[#F7F8FA] p-4 sm:p-6">
                        <div>
                            <div className="flex items-center gap-2.5">
                                <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#EAF0FF] text-[#2750B4] sm:h-9 sm:w-9">
                                    <Smartphone className="h-4 w-4" />
                                </span>
                                <span className="text-xs font-semibold tracking-wider text-[#0F1D3D] uppercase">
                                    Aplikasi Cek Bansos
                                </span>
                            </div>
                            <h3 className="mt-3 text-base font-bold text-[#0F1D3D] sm:mt-4">
                                Pembaruan Desil DTSEN
                            </h3>
                            <p
                                className={`mt-1.5 text-xs leading-relaxed text-slate-600 sm:mt-2 sm:block sm:text-sm ${
                                    showDetailsMobile ? 'block' : 'hidden'
                                }`}
                            >
                                Informasi dan pengusulan pembaruan desil DTSEN
                                diarahkan ke aplikasi Cek Bansos (daftar/masuk
                                akun, pilih Tambah Usulan, dan unggah foto
                                rumah).
                            </p>
                        </div>

                        <div className="mt-3.5 border-t border-slate-200/80 pt-3 sm:mt-5 sm:pt-4">
                            <Link
                                href={layananShow('pembaharuan-desil-dtsen')}
                                className="inline-flex items-center gap-1.5 text-xs font-semibold text-[#2750B4] transition-colors hover:text-[#0F1D3D]"
                            >
                                <span>Lihat Panduan DTSEN</span>
                                <ArrowRight className="h-3.5 w-3.5" />
                            </Link>
                        </div>
                    </div>
                </div>

                {/* Mobile Expand/Collapse for Channel Details & Portal Note */}
                <div className="mt-4 flex justify-center sm:hidden">
                    <button
                        type="button"
                        onClick={() => setShowDetailsMobile((prev) => !prev)}
                        aria-expanded={showDetailsMobile}
                        className="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-[#2750B4] transition-colors hover:bg-[#EAF0FF]/60"
                    >
                        <span>
                            {showDetailsMobile
                                ? 'Sembunyikan Rincian Jalur'
                                : 'Lihat Penjelasan & Catatan Portal'}
                        </span>
                        {showDetailsMobile ? (
                            <ChevronUp className="h-3.5 w-3.5" />
                        ) : (
                            <ChevronDown className="h-3.5 w-3.5" />
                        )}
                    </button>
                </div>

                {/* Disclaimer: Portal Informasi tanpa pengajuan online */}
                <div
                    className={`mx-auto mt-4 max-w-4xl items-start gap-3 rounded-xl border border-slate-200 bg-[#F7F8FA] px-4 py-3.5 text-xs leading-relaxed text-slate-600 sm:mt-8 sm:flex sm:items-center sm:px-5 sm:py-4 sm:text-sm ${
                        showDetailsMobile ? 'flex' : 'hidden'
                    }`}
                >
                    <Info className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4] sm:mt-0" />
                    <p>
                        <span className="font-semibold text-[#0F1D3D]">
                            Catatan Portal:
                        </span>{' '}
                        PepePort hanya menyediakan informasi persyaratan serta
                        panduan pengurusan layanan dan tidak menerima formulir
                        pengajuan maupun unggahan dokumen warga secara online.
                    </p>
                </div>
            </div>
        </section>
    );
}
