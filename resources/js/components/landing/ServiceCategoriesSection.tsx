import { Link } from '@inertiajs/react';
import {
    ArrowLeftRight,
    ArrowRight,
    FileCheck2,
    FileText,
    HeartHandshake,
    IdCard,
    UserCheck,
    Users,
    type LucideIcon,
} from 'lucide-react';
import { index as layananIndex, show as layananShow } from '@/routes/layanan';
import type { RouteDefinition } from '@/wayfinder';

interface ServiceCategoryCard {
    key: string;
    title: string;
    description: string;
    href: string | RouteDefinition<'get'>;
    icon: LucideIcon;
}

const serviceCategories: ServiceCategoryCard[] = [
    {
        key: 'surat-administrasi-desa',
        title: 'Surat Administrasi Desa',
        description:
            'Informasi pengurusan surat domisili, SKTM, belum menikah, beda nama, penghasilan, kematian, dan layanan administrasi desa lainnya.',
        href: `${layananIndex.url()}#kelompok-administrasi-desa`,
        icon: FileText,
    },
    {
        key: 'kartu-keluarga',
        title: 'Kartu Keluarga',
        description:
            'Panduan perubahan biodata, pecah KK, KK hilang, dan pembaruan KK.',
        href: layananShow('kartu-keluarga-kk'),
        icon: Users,
    },
    {
        key: 'ktp-elektronik',
        title: 'KTP Elektronik',
        description:
            'Informasi persyaratan pengurusan KTP hilang dan pembaruan KTP.',
        href: layananShow('ktp'),
        icon: IdCard,
    },
    {
        key: 'akta-kelahiran-kematian',
        title: 'Akta Kelahiran dan Kematian',
        description:
            'Panduan persyaratan pengurusan akta kelahiran dan akta kematian.',
        href: `${layananIndex.url()}#kelompok-adminduk-plavon`,
        icon: FileCheck2,
    },
    {
        key: 'perpindahan-penduduk',
        title: 'Perpindahan Penduduk',
        description: 'Informasi prosedur pindah masuk dan pindah keluar.',
        href: `${layananIndex.url()}#kelompok-adminduk-plavon`,
        icon: ArrowLeftRight,
    },
    {
        key: 'kartu-identitas-anak',
        title: 'Kartu Identitas Anak (KIA)',
        description: 'Panduan persyaratan pengurusan KIA baru.',
        href: layananShow('kartu-identitas-anak-kia'),
        icon: UserCheck,
    },
    {
        key: 'bansos-dan-kesehatan',
        title: 'Bantuan Sosial dan Kesehatan',
        description:
            'Informasi pembaruan desil DTSEN dan KIS BPJS PBPU Pemerintah Daerah.',
        href: `${layananIndex.url()}#kelompok-administrasi-desa`,
        icon: HeartHandshake,
    },
];

export default function ServiceCategoriesSection() {
    return (
        <section
            id="layanan"
            className="border-b border-slate-200 bg-[#F7F8FA] pt-28 pb-18 sm:pt-32 sm:pb-24 lg:pt-36"
        >
            <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                {/* Centered Heading & Description */}
                <div className="mx-auto max-w-2xl text-center">
                    <p className="text-xs font-semibold tracking-[0.16em] text-[#2750B4] uppercase">
                        Direktori Pelayanan Publik
                    </p>
                    <h2 className="mt-2.5 text-2xl leading-tight font-bold tracking-tight text-[#0F1D3D] sm:text-4xl">
                        Layanan Administrasi untuk Warga
                    </h2>
                    <p className="mt-3.5 text-sm leading-relaxed text-slate-600 sm:text-base">
                        Temukan informasi persyaratan dan panduan pengurusan
                        dokumen administrasi desa serta kependudukan dengan
                        lebih mudah.
                    </p>
                </div>

                {/* Responsive Grid: 3 columns desktop, 2 columns tablet, 1 column mobile */}
                <div className="mt-12 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    {serviceCategories.map((category, index) => {
                        const Icon = category.icon;
                        const isSeventhCard = index === 6;

                        return (
                            <Link
                                key={category.key}
                                href={category.href}
                                className={`group flex flex-col justify-between rounded-xl border border-slate-200/90 bg-white p-6 shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:border-[#2750B4]/45 hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-[#2750B4] ${
                                    isSeventhCard
                                        ? 'sm:col-span-2 sm:mx-auto sm:w-full sm:max-w-[calc(50%-0.75rem)] lg:col-span-1 lg:col-start-2 lg:mx-0 lg:max-w-none'
                                        : ''
                                }`}
                            >
                                <div>
                                    <div className="flex h-11 w-11 items-center justify-center rounded-lg bg-[#EAF0FF] text-[#2750B4] transition-colors duration-200 group-hover:bg-[#2750B4] group-hover:text-white">
                                        <Icon className="h-5 w-5" />
                                    </div>

                                    <h3 className="mt-5 text-base font-bold text-[#0F1D3D] transition-colors group-hover:text-[#2750B4] sm:text-lg">
                                        {category.title}
                                    </h3>

                                    <p className="mt-2 text-xs leading-relaxed text-slate-600 sm:text-sm">
                                        {category.description}
                                    </p>
                                </div>

                                <div className="mt-6 flex items-center justify-between border-t border-slate-100 pt-4 text-xs font-semibold text-[#2750B4]">
                                    <span>Lihat Persyaratan</span>
                                    <ArrowRight className="h-4 w-4 transition-transform duration-200 group-hover:translate-x-1" />
                                </div>
                            </Link>
                        );
                    })}
                </div>

                {/* Centered CTA Button */}
                <div className="mt-10 flex justify-center">
                    <Link
                        href={layananIndex()}
                        className="inline-flex items-center gap-2 rounded-lg bg-[#2750B4] px-6 py-3.5 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-[#1E3F91] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#2750B4]"
                    >
                        <span>Lihat Semua Layanan</span>
                        <ArrowRight className="h-4 w-4" />
                    </Link>
                </div>
            </div>
        </section>
    );
}
