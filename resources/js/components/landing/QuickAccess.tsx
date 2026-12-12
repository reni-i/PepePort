import { Link } from '@inertiajs/react';
import {
    ArrowUpRight,
    Bot,
    CalendarDays,
    ExternalLink,
    FileText,
    Megaphone,
    Store,
} from 'lucide-react';
import { index as beritaIndex } from '@/routes/berita';
import { index as kegiatanIndex } from '@/routes/kegiatan';
import { index as layananIndex } from '@/routes/layanan';
import { index as pepebotIndex } from '@/routes/pepebot';
import { index as umkmIndex } from '@/routes/umkm';
import type { RouteDefinition } from '@/wayfinder';

const services = [
    {
        code: '01',
        title: 'Layanan Administrasi Desa',
        category: 'Kantor Desa Pepe',
        description:
            'Informasi persyaratan dan panduan pengurusan surat keterangan serta dokumen administrasi langsung di Kantor Desa Pepe.',
        href: layananIndex() as RouteDefinition<'get'>,
        isRoute: true,
        icon: FileText,
    },
    {
        code: '02',
        title: 'Layanan Adminduk via PLAVON',
        category: 'Disdukcapil Sidoarjo',
        description:
            'Panduan pengajuan KK, KTP, pindah domisili, akta kelahiran, akta kematian, dan KIA secara mandiri melalui portal PLAVON Sidoarjo.',
        href: 'https://plavon.sidoarjokab.go.id/',
        isExternal: true,
        icon: ExternalLink,
    },
    {
        code: '03',
        title: 'Berita & Pengumuman Desa',
        category: 'Informasi',
        description:
            'Publikasi kabar desa, surat edaran, serta pengumuman penting bagi masyarakat.',
        href: beritaIndex() as RouteDefinition<'get'>,
        isRoute: true,
        icon: Megaphone,
    },
    {
        code: '04',
        title: 'Agenda Kegiatan Masyarakat',
        category: 'Kegiatan',
        description:
            'Jadwal kegiatan posyandu, kerja bakti, musyawarah desa, dan agenda sosial warga.',
        href: kegiatanIndex() as RouteDefinition<'get'>,
        isRoute: true,
        icon: CalendarDays,
    },
    {
        code: '05',
        title: 'Direktori UMKM Warga',
        category: 'Ekonomi Lokal',
        description:
            'Etalase usaha mikro dan produk unggulan masyarakat Desa Pepe untuk memperluas jangkauan pasar.',
        href: umkmIndex() as RouteDefinition<'get'>,
        isRoute: true,
        icon: Store,
    },
    {
        code: '06',
        title: 'Asisten Virtual PepeBot',
        category: 'Bantuan Interaktif',
        description:
            'Simulasi panduan tanya-jawab cepat untuk membantu warga menemukan informasi layanan desa.',
        href: pepebotIndex() as RouteDefinition<'get'>,
        isRoute: true,
        icon: Bot,
    },
];

export default function QuickAccess() {
    return (
        <section id="layanan" className="bg-[#F7F8FA] py-18 sm:py-24">
            <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div className="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:gap-14">
                    {/* Left Column: Editorial Intro */}
                    <div className="lg:col-span-4">
                        <div className="lg:sticky lg:top-24">
                            <p className="text-xs font-semibold tracking-[0.16em] text-[#2750B4] uppercase">
                                Direktori Layanan
                            </p>
                            <h2 className="mt-3 text-2xl leading-tight font-bold tracking-tight text-[#0F1D3D] sm:text-3xl">
                                Akses Layanan &amp; Fitur Portal Warga
                            </h2>
                            <p className="mt-4 text-sm leading-relaxed text-slate-600">
                                Seluruh layanan utama dirangkum dalam daftar
                                terstruktur agar warga dari berbagai kalangan
                                dapat menemukan kebutuhan informasinya tanpa
                                bingung.
                            </p>
                            <div className="mt-6 border-l-2 border-[#2750B4] pl-4 text-xs leading-relaxed text-slate-500">
                                PepePort menyajikan informasi dan persyaratan
                                resmi layanan. Pengurusan surat desa dilakukan
                                langsung di Kantor Desa Pepe, sedangkan layanan
                                Adminduk diajukan mandiri melalui PLAVON
                                Sidoarjo.
                            </div>
                        </div>
                    </div>

                    {/* Right Column: Clean Editorial Service Index (No heavy cards) */}
                    <div className="lg:col-span-8">
                        <div className="divide-y divide-slate-200 border-y border-slate-200">
                            {services.map((service) => {
                                const Icon = service.icon;
                                const content = (
                                    <>
                                        <div className="flex items-center gap-3 sm:col-span-2">
                                            <span className="text-xs font-semibold tracking-wider text-slate-400">
                                                {service.code}
                                            </span>
                                            <Icon className="h-4 w-4 text-[#2750B4]" />
                                        </div>

                                        <div className="sm:col-span-8">
                                            <div className="flex flex-wrap items-center gap-2.5">
                                                <h3 className="text-base font-semibold text-[#0F1D3D] transition-colors group-hover:text-[#2750B4]">
                                                    {service.title}
                                                </h3>
                                                <span className="text-[11px] font-medium text-slate-400">
                                                    • {service.category}
                                                </span>
                                            </div>
                                            <p className="mt-1 text-sm leading-relaxed text-slate-600">
                                                {service.description}
                                            </p>
                                        </div>

                                        <div className="flex items-center justify-start sm:col-span-2 sm:justify-end">
                                            <span className="inline-flex items-center gap-1 text-xs font-semibold text-[#2750B4] opacity-85 transition-all group-hover:translate-x-0.5 group-hover:opacity-100">
                                                Buka
                                                <ArrowUpRight className="h-3.5 w-3.5" />
                                            </span>
                                        </div>
                                    </>
                                );

                                const rowClass =
                                    'group grid grid-cols-1 gap-4 py-6 transition-colors hover:bg-white/70 sm:grid-cols-12 sm:items-center sm:px-4';

                                if ('isRoute' in service && service.isRoute) {
                                    return (
                                        <Link
                                            key={service.code}
                                            href={
                                                service.href as RouteDefinition<'get'>
                                            }
                                            className={rowClass}
                                        >
                                            {content}
                                        </Link>
                                    );
                                }

                                if (
                                    'isExternal' in service &&
                                    service.isExternal
                                ) {
                                    return (
                                        <a
                                            key={service.code}
                                            href={service.href as string}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            className={rowClass}
                                        >
                                            {content}
                                        </a>
                                    );
                                }

                                return (
                                    <a
                                        key={service.code}
                                        href={service.href as string}
                                        className={rowClass}
                                    >
                                        {content}
                                    </a>
                                );
                            })}
                        </div>
                    </div>
                </div>
            </div>
        </section>
    );
}
