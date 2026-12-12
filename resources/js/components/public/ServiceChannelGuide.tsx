import { usePage } from '@inertiajs/react';
import { Building2, ExternalLink, Info, MapPin } from 'lucide-react';

export type ServiceChannelType = 'kantor_desa' | 'plavon' | null;

interface ServiceChannelGuideProps {
    serviceChannel?: ServiceChannelType;
    externalUrl?: string | null;
}

const DEFAULT_PLAVON_URL = 'https://plavon.sidoarjokab.go.id/';

export function ServiceChannelGuide({
    serviceChannel = null,
    externalUrl = null,
}: ServiceChannelGuideProps) {
    const { portal } = usePage().props;
    const isVerified = Boolean(portal?.is_verified);
    const verifiedAddress = isVerified
        ? (portal?.contact?.office_address ?? null)
        : null;
    const plavonHref = externalUrl || DEFAULT_PLAVON_URL;

    if (serviceChannel === 'kantor_desa') {
        return (
            <div className="mt-6 rounded-xl border border-[#2750B4]/25 bg-[#EAF0FF]/65 p-4">
                <div className="flex items-start gap-2.5">
                    <Building2 className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                    <div className="space-y-2">
                        <p className="text-xs font-bold text-[#0F1D3D]">
                            Pengurusan di Kantor Desa Pepe
                        </p>
                        <p className="text-xs leading-relaxed text-slate-700">
                            PepePort hanya menyediakan informasi dan daftar
                            persyaratan layanan. Silakan siapkan berkas lengkap
                            dan datang langsung ke Kantor Desa Pepe untuk
                            mengurus layanan ini.
                        </p>
                        {verifiedAddress && (
                            <p className="flex items-start gap-1.5 text-[11px] leading-relaxed font-medium text-[#1B2434]">
                                <MapPin className="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#2750B4]" />
                                <span>{verifiedAddress}</span>
                            </p>
                        )}
                    </div>
                </div>
            </div>
        );
    }

    if (serviceChannel === 'plavon') {
        return (
            <div className="mt-6 rounded-xl border border-[#2750B4]/25 bg-[#EAF0FF]/65 p-4">
                <div className="flex items-start gap-2.5">
                    <ExternalLink className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                    <div className="space-y-2">
                        <p className="text-xs font-bold text-[#0F1D3D]">
                            Pengajuan Mandiri via PLAVON Sidoarjo
                        </p>
                        <p className="text-xs leading-relaxed text-slate-700">
                            Layanan Administrasi Kependudukan (Adminduk) tidak
                            diajukan melalui PepePort. Buat akun atau login di
                            portal PLAVON, pilih jenis layanan, lalu unggah foto
                            dokumen asli (bukan fotokopi).
                        </p>
                        <a
                            href={plavonHref}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="inline-flex w-full items-center justify-center gap-2 rounded-md bg-[#2750B4] px-4 py-2.5 text-xs font-semibold text-white transition-colors hover:bg-[#1E3F91]"
                        >
                            <span>Buka Portal PLAVON Sidoarjo</span>
                            <ExternalLink className="h-3.5 w-3.5" />
                        </a>
                    </div>
                </div>
            </div>
        );
    }

    return (
        <div className="mt-6 rounded-xl border border-[#2750B4]/25 bg-[#EAF0FF]/65 p-4">
            <div className="flex items-start gap-2.5">
                <Info className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                <div className="space-y-2.5">
                    <p className="text-xs font-bold text-[#0F1D3D]">
                        Informasi Jalur Pelayanan Resmi
                    </p>
                    <p className="text-xs leading-relaxed text-slate-700">
                        PepePort adalah portal digital informasi desa dan tidak
                        menerima pengajuan surat atau unggahan dokumen warga.
                    </p>
                    <ul className="space-y-2 border-t border-[#2750B4]/15 pt-2.5 text-xs leading-relaxed text-slate-700">
                        <li>
                            <span className="font-semibold text-[#1B2434]">
                                Layanan Administrasi Desa:
                            </span>{' '}
                            pelajari persyaratan lalu datang langsung ke Kantor
                            Desa Pepe.
                        </li>
                        <li>
                            <span className="font-semibold text-[#1B2434]">
                                Layanan Adminduk (Disdukcapil):
                            </span>{' '}
                            ajukan secara mandiri melalui portal resmi PLAVON
                            Sidoarjo.
                        </li>
                    </ul>
                    {verifiedAddress && (
                        <p className="flex items-start gap-1.5 text-[11px] leading-relaxed text-slate-600">
                            <MapPin className="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#2750B4]" />
                            <span>{verifiedAddress}</span>
                        </p>
                    )}
                    <a
                        href={plavonHref}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="inline-flex w-full items-center justify-center gap-2 rounded-md border border-[#2750B4]/30 bg-white px-4 py-2 text-xs font-semibold text-[#2750B4] transition-colors hover:bg-[#EAF0FF]"
                    >
                        <span>Kunjungi PLAVON Sidoarjo</span>
                        <ExternalLink className="h-3.5 w-3.5" />
                    </a>
                </div>
            </div>
        </div>
    );
}
