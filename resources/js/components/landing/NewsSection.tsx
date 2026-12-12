import { Link } from '@inertiajs/react';
import { ArrowRight, ArrowUpRight, CalendarDays, MapPin } from 'lucide-react';
import type { NewsArticle } from '@/data/berita';
import type { VillageActivity } from '@/data/kegiatan';
import { index as beritaIndex, show as beritaShow } from '@/routes/berita';
import {
    index as kegiatanIndex,
    show as kegiatanShow,
} from '@/routes/kegiatan';

interface NewsSectionProps {
    articles?: NewsArticle[];
    activities?: VillageActivity[];
}

export default function NewsSection({
    articles = [],
    activities = [],
}: NewsSectionProps) {
    const [leadStory, ...secondaryStories] = articles.slice(0, 3);
    const previewActivities = activities.slice(0, 3);

    return (
        <section
            id="berita"
            className="border-b border-slate-200 bg-[#F7F8FA] py-18 sm:py-24"
        >
            <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                {/* Editorial Section Header */}
                <div className="flex flex-col justify-between gap-4 border-b border-slate-200 pb-6 sm:flex-row sm:items-end">
                    <div>
                        <p className="text-xs font-semibold tracking-[0.16em] text-[#2750B4] uppercase">
                            Kabar &amp; Agenda Desa
                        </p>
                        <h2 className="mt-2 text-2xl font-bold tracking-tight text-[#0F1D3D] sm:text-4xl">
                            Berita &amp; Kegiatan Terbaru
                        </h2>
                    </div>
                    <div className="flex flex-wrap items-center gap-4">
                        <span className="inline-flex w-fit items-center border border-[#2750B4]/25 bg-[#EAF0FF] px-3 py-1 text-[11px] font-semibold text-[#2750B4]">
                            Berita Desa Terverifikasi
                        </span>
                        <Link
                            href={beritaIndex()}
                            className="inline-flex items-center gap-1.5 text-xs font-semibold text-[#2750B4] transition-colors hover:text-[#0F1D3D]"
                        >
                            Lihat Semua Berita
                            <ArrowRight className="h-3.5 w-3.5" />
                        </Link>
                        <Link
                            href={kegiatanIndex()}
                            className="inline-flex items-center gap-1.5 text-xs font-semibold text-[#0F1D3D] transition-colors hover:text-[#2750B4]"
                        >
                            Agenda Kegiatan
                            <ArrowRight className="h-3.5 w-3.5" />
                        </Link>
                    </div>
                </div>

                {/* Editorial Magazine Layout: 7-col Lead Story + 5-col Compact List */}
                {!leadStory ? (
                    <div className="mt-10 rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
                        Belum ada berita yang dipublikasikan saat ini.
                    </div>
                ) : (
                    <div className="mt-10 grid grid-cols-1 gap-10 lg:grid-cols-12">
                        {/* Lead Story */}
                        <article
                            className={`group lg:col-span-7 ${
                                leadStory.image
                                    ? ''
                                    : 'flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8'
                            }`}
                        >
                            <div>
                                {leadStory.image && (
                                    <Link
                                        href={beritaShow(leadStory.slug)}
                                        className="mb-5 block overflow-hidden rounded-lg bg-slate-200"
                                    >
                                        <img
                                            src={leadStory.image}
                                            alt={leadStory.title}
                                            className="aspect-[16/10] w-full object-cover transition-transform duration-500 group-hover:scale-[1.02]"
                                        />
                                    </Link>
                                )}

                                <div className="flex flex-wrap items-center gap-3 text-xs">
                                    <span className="font-semibold tracking-wider text-[#2750B4] uppercase">
                                        {leadStory.category}
                                    </span>
                                    <span className="text-slate-300">/</span>
                                    <span className="text-slate-500">
                                        {leadStory.publishedAt}
                                    </span>
                                    <span className="text-slate-300">/</span>
                                    <span className="text-slate-500">
                                        Sumber: {leadStory.sourceName}
                                    </span>
                                </div>

                                <h3 className="mt-3 text-xl leading-snug font-bold text-[#0F1D3D] transition-colors group-hover:text-[#2750B4] sm:text-2xl lg:text-[1.7rem]">
                                    <Link href={beritaShow(leadStory.slug)}>
                                        {leadStory.title}
                                    </Link>
                                </h3>
                                <p className="mt-3 text-sm leading-relaxed text-slate-600 sm:text-base">
                                    {leadStory.excerpt}
                                </p>
                            </div>

                            <div
                                className={
                                    leadStory.image
                                        ? 'mt-5'
                                        : 'mt-6 border-t border-slate-100 pt-5'
                                }
                            >
                                <Link
                                    href={beritaShow(leadStory.slug)}
                                    className="inline-flex items-center gap-1.5 border-b border-[#2750B4] pb-0.5 text-xs font-semibold text-[#2750B4] transition-colors hover:border-[#0F1D3D] hover:text-[#0F1D3D]"
                                >
                                    Baca Artikel Selengkapnya
                                    <ArrowUpRight className="h-3.5 w-3.5" />
                                </Link>
                            </div>
                        </article>

                        {/* Secondary Editorial Column */}
                        <div className="flex flex-col justify-between divide-y divide-slate-200 border-t border-slate-200 lg:col-span-5 lg:border-t-0">
                            {secondaryStories.map((item) => (
                                <article
                                    key={item.id}
                                    className="group flex flex-col gap-4 py-6 sm:flex-row sm:items-start first:lg:pt-0"
                                >
                                    {item.image && (
                                        <Link
                                            href={beritaShow(item.slug)}
                                            className="block w-full shrink-0 overflow-hidden rounded-md bg-slate-200 sm:w-36"
                                        >
                                            <img
                                                src={item.image}
                                                alt={item.title}
                                                className="aspect-[4/3] w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]"
                                            />
                                        </Link>
                                    )}

                                    <div className="flex-1">
                                        <div className="flex flex-wrap items-center gap-2 text-[11px]">
                                            <span className="font-semibold tracking-wider text-[#2750B4] uppercase">
                                                {item.category}
                                            </span>
                                            <span className="text-slate-300">
                                                /
                                            </span>
                                            <span className="text-slate-500">
                                                {item.publishedAt}
                                            </span>
                                        </div>

                                        <h3 className="mt-1.5 text-base leading-snug font-bold text-[#0F1D3D] transition-colors group-hover:text-[#2750B4]">
                                            <Link href={beritaShow(item.slug)}>
                                                {item.title}
                                            </Link>
                                        </h3>
                                        <p className="mt-1.5 line-clamp-2 text-xs leading-relaxed text-slate-600">
                                            {item.excerpt}
                                        </p>

                                        <Link
                                            href={beritaShow(item.slug)}
                                            className="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-[#2750B4] hover:text-[#0F1D3D]"
                                        >
                                            Baca Artikel
                                            <ArrowUpRight className="h-3.5 w-3.5" />
                                        </Link>
                                    </div>
                                </article>
                            ))}

                            <div className="pt-6 text-xs leading-relaxed text-slate-500">
                                Catatan: Ringkasan berita disusun berdasarkan
                                publikasi resmi Pemerintah Desa Pepe
                                (pepe-sedati.desa.id) dan media terverifikasi.
                                Foto pada beberapa artikel merupakan foto
                                ilustrasi kegiatan sejenis berlisensi CC BY-SA
                                4.0; sumber dan tautan berita asli tersedia di
                                setiap halaman artikel.
                            </div>
                        </div>
                    </div>
                )}

                {/* Compact Village Activities Strip */}
                <div className="mt-14 border-t border-slate-200 pt-10">
                    <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                        <div className="flex items-center gap-2.5">
                            <span className="flex h-8 w-8 items-center justify-center rounded-lg bg-[#EAF0FF] text-[#2750B4]">
                                <CalendarDays className="h-4 w-4" />
                            </span>
                            <div>
                                <h3 className="text-lg font-bold tracking-tight text-[#0F1D3D]">
                                    Agenda &amp; Kegiatan Desa
                                </h3>
                                <p className="text-xs text-slate-500">
                                    Jadwal mendatang serta dokumentasi kegiatan
                                    warga Desa Pepe.
                                </p>
                            </div>
                        </div>
                        <Link
                            href={kegiatanIndex()}
                            className="inline-flex items-center gap-1.5 text-xs font-semibold text-[#2750B4] transition-colors hover:text-[#0F1D3D]"
                        >
                            Jelajahi Kalender Kegiatan
                            <ArrowRight className="h-3.5 w-3.5" />
                        </Link>
                    </div>

                    {previewActivities.length === 0 ? (
                        <div className="mt-5 rounded-xl border border-slate-200 bg-white p-6 text-center text-xs text-slate-500 sm:text-sm">
                            Belum ada kegiatan desa yang dipublikasikan saat
                            ini.
                        </div>
                    ) : (
                        <div className="mt-6 grid grid-cols-1 gap-5 md:grid-cols-3">
                            {previewActivities.map((activity) => (
                                <article
                                    key={activity.id}
                                    className="group flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 transition-colors hover:border-[#2750B4]/40"
                                >
                                    <div>
                                        <div className="flex items-start justify-between gap-3">
                                            <div className="flex items-center gap-3">
                                                <div className="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-lg bg-[#0F1D3D] text-white">
                                                    <span className="text-base leading-none font-bold">
                                                        {activity.dayNumber}
                                                    </span>
                                                    <span className="mt-0.5 text-[10px] font-semibold tracking-wider text-[#AFC8FF] uppercase">
                                                        {activity.monthShort}
                                                    </span>
                                                </div>
                                                <div className="space-y-1">
                                                    <span className="inline-block text-[11px] font-semibold tracking-wider text-[#2750B4] uppercase">
                                                        {activity.category}
                                                    </span>
                                                    <p className="text-[11px] font-medium text-slate-500">
                                                        {activity.dateLabel}
                                                    </p>
                                                </div>
                                            </div>
                                            <span
                                                className={`shrink-0 rounded-full px-2.5 py-0.5 text-[10px] font-semibold ${
                                                    activity.status ===
                                                    'akan_datang'
                                                        ? 'bg-[#EAF0FF] text-[#2750B4]'
                                                        : 'bg-slate-100 text-slate-600'
                                                }`}
                                            >
                                                {activity.status ===
                                                'akan_datang'
                                                    ? 'Akan Datang'
                                                    : 'Terlaksana'}
                                            </span>
                                        </div>

                                        <h4 className="mt-4 line-clamp-2 text-sm leading-snug font-bold text-[#0F1D3D] transition-colors group-hover:text-[#2750B4]">
                                            <Link
                                                href={kegiatanShow(
                                                    activity.slug,
                                                )}
                                            >
                                                {activity.title}
                                            </Link>
                                        </h4>
                                        <p className="mt-1.5 line-clamp-2 text-xs leading-relaxed text-slate-600">
                                            {activity.summary}
                                        </p>
                                    </div>

                                    <div className="mt-4 flex items-center justify-between gap-3 border-t border-slate-100 pt-3">
                                        <span className="inline-flex min-w-0 items-center gap-1.5 truncate text-[11px] text-slate-500">
                                            <MapPin className="h-3 w-3 shrink-0 text-[#2750B4]" />
                                            <span className="truncate">
                                                {activity.location}
                                            </span>
                                        </span>
                                        <Link
                                            href={kegiatanShow(activity.slug)}
                                            className="inline-flex shrink-0 items-center gap-1 text-[11px] font-semibold text-[#2750B4] hover:text-[#0F1D3D]"
                                        >
                                            Detail
                                            <ArrowUpRight className="h-3 w-3" />
                                        </Link>
                                    </div>
                                </article>
                            ))}
                        </div>
                    )}
                </div>
            </div>
        </section>
    );
}
