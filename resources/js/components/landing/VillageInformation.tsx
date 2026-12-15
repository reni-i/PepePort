import { Link } from '@inertiajs/react';
import {
    ArrowRight,
    CheckCircle2,
    ChevronDown,
    ChevronUp,
    Info,
} from 'lucide-react';
import { useState } from 'react';
import { profilDesa } from '@/routes';
import type { HomeProfileProps } from '@/types';

const portalPrinciples = [
    {
        title: 'Pelayanan Terstruktur',
        description:
            'Memudahkan warga memahami syarat dan alur layanan administrasi desa sebelum datang ke balai desa.',
    },
    {
        title: 'Keterbukaan Informasi',
        description:
            'Menyediakan ruang publikasi resmi untuk pengumuman, agenda kegiatan, dan informasi kemasyarakatan.',
    },
    {
        title: 'Dukungan Ekonomi Desa',
        description:
            'Memberi panggung digital yang layak bagi pelaku UMKM warga agar lebih dikenal masyarakat luas.',
    },
    {
        title: 'Ramah Perangkat Warga',
        description:
            'Tampilan ringan, jelas dibaca, dan nyaman diakses melalui ponsel maupun komputer.',
    },
];

interface VillageInformationProps {
    profile: HomeProfileProps;
}

export default function VillageInformation({
    profile,
}: VillageInformationProps) {
    const [showDetailsMobile, setShowDetailsMobile] = useState(false);

    const adminRegion = [
        profile.district_name ? `Kec. ${profile.district_name}` : null,
        profile.regency_name,
        profile.province_name,
    ]
        .filter(Boolean)
        .join(', ');

    const verifiedFacts = profile.is_verified
        ? [
              adminRegion !== ''
                  ? { label: 'Wilayah Administratif', value: adminRegion }
                  : null,
              profile.area_size
                  ? { label: 'Luas Wilayah', value: profile.area_size }
                  : null,
              profile.population_summary
                  ? {
                        label: 'Jumlah Penduduk',
                        value: profile.population_summary,
                    }
                  : null,
              profile.territory_divisions
                  ? {
                        label: 'Pembagian Wilayah',
                        value: profile.territory_divisions,
                    }
                  : null,
              profile.service_hours
                  ? { label: 'Jam Layanan', value: profile.service_hours }
                  : null,
          ].filter(
              (item): item is { label: string; value: string } => item !== null,
          )
        : [];

    return (
        <section
            id="profil-desa"
            className="border-b border-slate-200 bg-white py-12 sm:py-24"
        >
            <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div className="grid grid-cols-1 gap-8 sm:gap-12 lg:grid-cols-12">
                    {/* Left Column: Editorial Statement + Verified Summary / Honest Notice */}
                    <div className="lg:col-span-5">
                        <p className="text-xs font-semibold tracking-[0.16em] text-[#2750B4] uppercase">
                            Tentang Portal Desa
                        </p>
                        <h2 className="mt-2.5 text-2xl leading-tight font-bold tracking-tight text-[#0F1D3D] sm:mt-3 sm:text-4xl">
                            Menghubungkan Layanan {profile.village_name} dalam
                            Satu Pintu
                        </h2>
                        <p className="mt-3 text-sm leading-relaxed text-slate-600 sm:mt-4 sm:text-base">
                            {profile.portal_name} dikembangkan sebagai wajah
                            digital {profile.village_name} yang mengutamakan
                            kejelasan informasi, kemudahan akses warga, dan
                            dukungan nyata bagi ekonomi lokal.
                        </p>

                        <div className="mt-4 sm:mt-5">
                            <Link
                                href={profilDesa()}
                                className="inline-flex items-center gap-1.5 border-b border-[#2750B4] pb-0.5 text-sm font-semibold text-[#2750B4] transition-colors hover:border-[#0F1D3D] hover:text-[#0F1D3D]"
                            >
                                Lihat Profil Lengkap Desa
                                <ArrowRight className="h-4 w-4" />
                            </Link>
                        </div>

                        {profile.is_verified ? (
                            <div className="mt-6 border border-[#2750B4]/20 bg-[#F7F8FA] p-4 sm:mt-8 sm:p-5">
                                <div className="flex items-start gap-3">
                                    <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                                    <div className="w-full">
                                        <p className="text-xs font-semibold tracking-wide text-[#0F1D3D] uppercase">
                                            Informasi Singkat{' '}
                                            {profile.village_name}
                                        </p>

                                        {verifiedFacts.length > 0 ? (
                                            <dl className="mt-2.5 grid grid-cols-1 gap-2.5 sm:mt-3 sm:grid-cols-2">
                                                {verifiedFacts.map(
                                                    (fact, index) => (
                                                        <div
                                                            key={fact.label}
                                                            className={
                                                                index >= 2 &&
                                                                !showDetailsMobile
                                                                    ? 'hidden sm:block'
                                                                    : 'block'
                                                            }
                                                        >
                                                            <dt className="text-[11px] font-medium text-slate-500">
                                                                {fact.label}
                                                            </dt>
                                                            <dd className="text-xs font-semibold text-[#0F1D3D]">
                                                                {fact.value}
                                                            </dd>
                                                        </div>
                                                    ),
                                                )}
                                            </dl>
                                        ) : (
                                            <p className="mt-1.5 text-xs leading-relaxed text-slate-600">
                                                Profil resmi{' '}
                                                {profile.village_name} telah
                                                terverifikasi. Rincian data
                                                wilayah dapat dilihat pada
                                                halaman Profil Desa.
                                            </p>
                                        )}
                                    </div>
                                </div>
                            </div>
                        ) : (
                            <div className="mt-6 border border-slate-200 bg-[#F7F8FA] p-4 sm:mt-8 sm:p-5">
                                <div className="flex items-start gap-3">
                                    <Info className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                                    <div>
                                        <p className="text-xs font-semibold tracking-wide text-[#0F1D3D] uppercase">
                                            Status Data Resmi Desa
                                        </p>
                                        <p className="mt-1.5 text-xs leading-relaxed text-slate-600">
                                            Statistik demografis, alamat kantor
                                            lengkap, dan jadwal pelayanan resmi
                                            sengaja belum ditampilkan hingga
                                            data terverifikasi dari Pemerintah{' '}
                                            {profile.village_name} tersedia.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        )}

                        <div className="mt-4 sm:hidden">
                            <button
                                type="button"
                                onClick={() =>
                                    setShowDetailsMobile((prev) => !prev)
                                }
                                aria-expanded={showDetailsMobile}
                                className="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-[#F7F8FA] px-4 py-2 text-xs font-semibold text-[#2750B4] transition-colors hover:bg-[#EAF0FF]"
                            >
                                <span>
                                    {showDetailsMobile
                                        ? 'Ringkas Informasi'
                                        : 'Selengkapnya'}
                                </span>
                                {showDetailsMobile ? (
                                    <ChevronUp className="h-3.5 w-3.5" />
                                ) : (
                                    <ChevronDown className="h-3.5 w-3.5" />
                                )}
                            </button>
                        </div>
                    </div>

                    {/* Right Column: Clean Typographic 2x2 Grid with Hairlines */}
                    <div
                        className={`grid-cols-1 gap-x-10 gap-y-6 sm:grid sm:grid-cols-2 sm:gap-y-8 lg:col-span-7 lg:pl-8 ${
                            showDetailsMobile ? 'grid' : 'hidden'
                        }`}
                    >
                        {portalPrinciples.map((item, index) => (
                            <div
                                key={item.title}
                                className="border-t border-slate-200 pt-4 sm:pt-5"
                            >
                                <span className="text-xs font-semibold text-[#2750B4]">
                                    0{index + 1}
                                </span>
                                <h3 className="mt-1.5 text-base font-bold text-[#0F1D3D] sm:mt-2">
                                    {item.title}
                                </h3>
                                <p className="mt-1.5 text-sm leading-relaxed text-slate-600 sm:mt-2">
                                    {item.description}
                                </p>
                            </div>
                        ))}
                    </div>
                </div>
            </div>
        </section>
    );
}
