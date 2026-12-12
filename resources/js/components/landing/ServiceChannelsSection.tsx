import { Link } from '@inertiajs/react';
import {
    ArrowRight,
    Building2,
    ExternalLink,
    Info,
    Smartphone,
} from 'lucide-react';
import { index as layananIndex, show as layananShow } from '@/routes/layanan';

const PLAVON_URL = 'https://plavon.sidoarjokab.go.id/';

export default function ServiceChannelsSection() {
    return (
        <section
            id="kanal-layanan"
            className="border-b border-slate-200 bg-white py-16 sm:py-20"
        >
            <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div className="mx-auto max-w-2xl text-center">
                    <p className="text-xs font-semibold tracking-[0.16em] text-[#2750B4] uppercase">
                        Kanal Pengurusan Layanan
                    </p>
                    <h2 className="mt-2.5 text-2xl leading-tight font-bold tracking-tight text-[#0F1D3D] sm:text-3xl">
                        Ketahui Jalur Pengajuan Sebelum Mengurus Dokumen
                    </h2>
                    <p className="mt-3 text-sm leading-relaxed text-slate-600 sm:text-base">
                        Setiap kelompok layanan memiliki kanal pengurusan resmi
                        masing-masing agar warga tidak keliru saat menyiapkan
                        maupun mengajukan berkas.
                    </p>
                </div>

                <div className="mt-10 grid grid-cols-1 gap-6 lg:grid-cols-3">
                    {/* Jalur Kantor Desa Pepe */}
                    <div className="flex flex-col justify-between rounded-xl border border-slate-200 bg-[#F7F8FA] p-6">
                        <div>
                            <div className="flex items-center gap-2.5">
                                <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#EAF0FF] text-[#2750B4]">
                                    <Building2 className="h-4 w-4" />
                                </span>
                                <span className="text-xs font-semibold tracking-wider text-[#0F1D3D] uppercase">
                                    Kantor Desa Pepe
                                </span>
                            </div>
                            <h3 className="mt-4 text-base font-bold text-[#0F1D3D]">
                                Layanan Administrasi Desa
                            </h3>
                            <p className="mt-2 text-xs leading-relaxed text-slate-600 sm:text-sm">
                                Layanan administrasi desa dilakukan langsung di
                                Kantor Desa Pepe. Warga cukup membaca daftar
                                syarat di PepePort lalu membawa berkas ke
                                petugas balai desa.
                            </p>
                        </div>

                        <div className="mt-5 border-t border-slate-200/80 pt-4">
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
                    <div className="flex flex-col justify-between rounded-xl border border-[#2750B4]/20 bg-[#EAF0FF]/45 p-6">
                        <div>
                            <div className="flex items-center gap-2.5">
                                <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#2750B4] text-white">
                                    <ExternalLink className="h-4 w-4" />
                                </span>
                                <span className="text-xs font-semibold tracking-wider text-[#2750B4] uppercase">
                                    PLAVON Sidoarjo
                                </span>
                            </div>
                            <h3 className="mt-4 text-base font-bold text-[#0F1D3D]">
                                Layanan Adminduk Disdukcapil
                            </h3>
                            <p className="mt-2 text-xs leading-relaxed text-slate-700 sm:text-sm">
                                Layanan administrasi kependudukan (Adminduk)
                                diajukan secara mandiri melalui portal resmi
                                PLAVON Sidoarjo dengan mengunggah foto dokumen
                                asli.
                            </p>
                        </div>

                        <div className="mt-5 border-t border-[#2750B4]/15 pt-4">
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
                    <div className="flex flex-col justify-between rounded-xl border border-slate-200 bg-[#F7F8FA] p-6">
                        <div>
                            <div className="flex items-center gap-2.5">
                                <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#EAF0FF] text-[#2750B4]">
                                    <Smartphone className="h-4 w-4" />
                                </span>
                                <span className="text-xs font-semibold tracking-wider text-[#0F1D3D] uppercase">
                                    Aplikasi Cek Bansos
                                </span>
                            </div>
                            <h3 className="mt-4 text-base font-bold text-[#0F1D3D]">
                                Pembaruan Desil DTSEN
                            </h3>
                            <p className="mt-2 text-xs leading-relaxed text-slate-600 sm:text-sm">
                                Informasi dan pengusulan pembaruan desil DTSEN
                                diarahkan ke aplikasi Cek Bansos (daftar/masuk
                                akun, pilih Tambah Usulan, dan unggah foto
                                rumah).
                            </p>
                        </div>

                        <div className="mt-5 border-t border-slate-200/80 pt-4">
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

                {/* Disclaimer: Portal Informasi tanpa pengajuan online */}
                <div className="mx-auto mt-8 flex max-w-4xl items-start gap-3 rounded-xl border border-slate-200 bg-[#F7F8FA] px-5 py-4 text-xs leading-relaxed text-slate-600 sm:items-center sm:text-sm">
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
