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
            className="border-b border-slate-200 bg-[#F7F8FA] py-12 sm:py-24"
        >
            <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                {/* Editorial Section Header */}
                <div className="flex flex-col justify-between gap-4 border-b border-slate-200 pb-5 sm:flex-row sm:items-end sm:pb-6">
                    <div>
                        <p className="text-xs font-semibold tracking-[0.16em] text-[#2750B4] uppercase">
                            Kabar &amp; Agenda Desa
                        </p>
                        <h2 className="mt-2 text-2xl font-bold tracking-tight text-[#0F1D3D] sm:text-4xl">
                            Berita &amp; Kegiatan Terbaru
                        </h2>
                    </div>
                    <div className="flex flex-wrap items-center gap-3 sm:gap-4">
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
                    <div className="mt-7 rounded-xl border border-slate-200 bg-white p-6 text-center text-sm text-slate-500 sm:mt-10 sm:p-8">
                        Belum ada berita yang dipublikasikan saat ini.
                    </div>
                ) : (
                    <div className="mt-7 grid grid-cols-1 gap-7 sm:mt-10 sm:gap-10 lg:grid-cols-12">
                        {/* Lead Story */}
                        <article
                            className={`group lg:col-span-7 ${
                                leadStory.image
                                    ? ''
                                    : 'flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 shadow-xs sm:p-8'
                            }`}
                        >
                            <div>
                                {leadStory.image && (
                                    <Link
                                        href={beritaShow(leadStory.slug)}
                                        className="mb-4 block overflow-hidden rounded-lg bg-slate-200 sm:mb-5"
                                    >
                                        <img
                                            src={leadStory.image}
                                            alt={leadStory.title}
                                            className="aspect-[16/10] w-full object-cover transition-transform duration-500 group-hover:scale-[1.02]"
                                        />
                                    </Link>
                                )}

                                <div className="flex flex-wrap items-center gap-2 text-xs sm:gap-3">
                                    <span className="font-semibold tracking-wider text-[#2750B4] uppercase">
                                        {leadStory.category}
                                    </span>
                                    <span className="text-slate-300">/</span>
                                    <span className="text-slate-500">
                                        {leadStory.publishedAt}
                                    </span>
                                    <span className="hidden text-slate-300 sm:inline">
                                        /
                                    </span>
                                    <span className="hidden text-slate-500 sm:inline">
                                        Sumber: {leadStory.sourceName}
                                    </span>
                                </div>

                                <h3 className="mt-2.5 text-lg leading-snug font-bold text-[#0F1D3D] transition-colors group-hover:text-[#2750B4] sm:mt-3 sm:text-2xl lg:text-[1.7rem]">
                                    <Link href={beritaShow(leadStory.slug)}>
                                        {leadStory.title}
                                    </Link>
                                </h3>
                                <p className="mt-2 line-clamp-3 text-sm leading-relaxed text-slate-600 sm:mt-3 sm:line-clamp-none sm:text-base">
                                    {leadStory.excerpt}
                                </p>
                            </div>

                            <div
                                className={
                                    leadStory.image
                                        ? 'mt-4 sm:mt-5'
                                        : 'mt-5 border-t border-slate-100 pt-4 sm:mt-6 sm:pt-5'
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

                        {/* Secondary Editorial Column (Show 1 secondary on mobile = max 2 news, all 3 on tablet/desktop) */}
                        <div className="flex flex-col justify-between divide-y divide-slate-200 border-t border-slate-200 lg:col-span-5 lg:border-t-0">
                            {secondaryStories.map((item, index) => (
                                <article
                                    key={item.id}
                                    className={`group flex-row items-start gap-3.5 py-4 sm:gap-4 sm:py-6 first:lg:pt-0 ${
                                        index > 0 ? 'hidden sm:flex' : 'flex'
                                    }`}
                                >
                                    {item.image && (
                                        <Link
                                            href={beritaShow(item.slug)}
                                            className="block w-24 shrink-0 overflow-hidden rounded-md bg-slate-200 sm:w-36"
                                        >
                                            <img
                                                src={item.image}
                                                alt={item.title}
                                                className="aspect-[4/3] w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]"
                                            />
                                        </Link>
                                    )}

                                    <div className="min-w-0 flex-1">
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

                                        <h3 className="mt-1 line-clamp-2 text-sm leading-snug font-bold text-[#0F1D3D] transition-colors group-hover:text-[#2750B4] sm:mt-1.5 sm:line-clamp-none sm:text-base">
                                            <Link href={beritaShow(item.slug)}>
                                                {item.title}
                                            </Link>
                                        </h3>
                                        <p className="mt-1.5 line-clamp-2 hidden text-xs leading-relaxed text-slate-600 sm:block">
                                            {item.excerpt}
                                        </p>

                                        <Link
                                            href={beritaShow(item.slug)}
                                            className="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-[#2750B4] hover:text-[#0F1D3D] sm:mt-3"
                                        >
                                            Baca Artikel
                                            <ArrowUpRight className="h-3.5 w-3.5" />
                                        </Link>
                                    </div>
                                </article>
                            ))}

                            <div className="pt-4 text-[11px] leading-relaxed text-slate-500 sm:pt-6 sm:text-xs">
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

                {leadStory && (
                    <div className="mt-5 sm:hidden">
                        <Link
                            href={beritaIndex()}
                            className="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-[#2750B4]/30 bg-white px-4 py-2.5 text-xs font-semibold text-[#2750B4] transition-colors hover:bg-[#EAF0FF]"
                        >
                            <span>Lihat Semua Berita</span>
                            <ArrowRight className="h-3.5 w-3.5" />
                        </Link>
                    </div>
                )}

                {/* Compact Village Activities Strip */}
                <div className="mt-10 border-t border-slate-200 pt-8 sm:mt-14 sm:pt-10">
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
                        <>
                            <div className="mt-5 grid grid-cols-1 gap-4 sm:mt-6 sm:gap-5 md:grid-cols-3">
                                {previewActivities.map((activity, index) => (
                                    <article
                                        key={activity.id}
                                        className={`group flex-col justify-between rounded-xl border border-slate-200 bg-white p-4 transition-colors hover:border-[#2750B4]/40 sm:p-5 ${
                                            index >= 2
                                                ? 'hidden sm:flex'
                                                : 'flex'
                                        }`}
                                    >
                                        <div>
                                            <div className="flex items-start justify-between gap-3">
                                                <div className="flex items-center gap-3">
                                                    <div className="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-lg bg-[#0F1D3D] text-white">
                                                        <span className="text-base leading-none font-bold">
                                                            {activity.dayNumber}
                                                        </span>
                                                        <span className="mt-0.5 text-[10px] font-semibold tracking-wider text-[#AFC8FF] uppercase">
                                                            {
                                                                activity.monthShort
                                                            }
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
                                                href={kegiatanShow(
                                                    activity.slug,
                                                )}
                                                className="inline-flex shrink-0 items-center gap-1 text-[11px] font-semibold text-[#2750B4] hover:text-[#0F1D3D]"
                                            >
                                                Detail
                                                <ArrowUpRight className="h-3 w-3" />
                                            </Link>
                                        </div>
                                    </article>
                                ))}
                            </div>
                            <div className="mt-4 sm:hidden">
                                <Link
                                    href={kegiatanIndex()}
                                    className="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-[#2750B4]/30 bg-white px-4 py-2.5 text-xs font-semibold text-[#2750B4] transition-colors hover:bg-[#EAF0FF]"
                                >
                                    <span>Lihat Semua Kegiatan</span>
                                    <ArrowRight className="h-3.5 w-3.5" />
                                </Link>
                            </div>
                        </>
                    )}
                </div>
            </div>
        </section>
    );
}
