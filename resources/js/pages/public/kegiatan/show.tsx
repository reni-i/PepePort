import { Head, Link } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    Calendar,
    Clock,
    ExternalLink,
    MapPin,
    Users,
} from 'lucide-react';
import {
    EmptyState,
    SubpageHeader,
    safeExternalHttpUrl,
} from '@/components/public';
import type { VillageActivity } from '@/data/kegiatan';
import { PublicSection } from '@/layouts/public-layout';
import { home } from '@/routes';
import {
    index as kegiatanIndex,
    show as kegiatanShow,
} from '@/routes/kegiatan';

interface KegiatanShowProps {
    activity?: VillageActivity | null;
    relatedActivities?: VillageActivity[];
}

export default function KegiatanShow({
    activity = null,
    relatedActivities = [],
}: KegiatanShowProps) {
    if (!activity) {
        return (
            <>
                <Head title="Kegiatan Tidak Ditemukan" />
                <SubpageHeader
                    breadcrumbs={[
                        { label: 'Beranda', href: home() },
                        { label: 'Kegiatan', href: kegiatanIndex() },
                        { label: 'Tidak Ditemukan' },
                    ]}
                    label="AGENDA & PROGRAM"
                    title="Kegiatan Tidak Ditemukan"
                    description="Maaf, agenda atau kegiatan yang Anda cari tidak tersedia."
                />
                <PublicSection tone="white" bordered={false}>
                    <EmptyState
                        title="Agenda tidak tersedia"
                        description="Silakan kembali ke halaman daftar kegiatan untuk melihat agenda dan jadwal lainnya."
                        actionLabel="Kembali ke Daftar Kegiatan"
                        onAction={() => {
                            window.location.href = kegiatanIndex.url();
                        }}
                    />
                </PublicSection>
            </>
        );
    }

    const safeSourceUrl = safeExternalHttpUrl(activity.sourceUrl);

    const isUpcoming = activity.status === 'akan_datang';

    return (
        <>
            <Head title={activity.title} />

            {/* Header Detail Kegiatan — Soft Blue Editorial Hero */}
            <section className="relative overflow-hidden border-y border-[#C7D7FA]/85 bg-gradient-to-br from-[#E8EEFC] via-[#DCE7FF]/80 to-[#EFF4FF]">
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,rgba(39,80,180,0.11)_0%,rgba(15,29,61,0.04)_46%,transparent_74%)]"
                />
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute -top-16 right-16 h-44 w-44 rounded-full border border-[#2750B4]/12"
                />
                <div className="relative mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
                    <nav
                        aria-label="Breadcrumb"
                        className="flex flex-wrap items-center gap-2 text-xs font-medium text-[#0F1D3D]/65"
                    >
                        <Link
                            href={home()}
                            className="transition-colors hover:text-[#2750B4]"
                        >
                            Beranda
                        </Link>
                        <span aria-hidden="true" className="text-[#2750B4]/45">
                            /
                        </span>
                        <Link
                            href={kegiatanIndex()}
                            className="transition-colors hover:text-[#2750B4]"
                        >
                            Kegiatan
                        </Link>
                        <span aria-hidden="true" className="text-[#2750B4]/45">
                            /
                        </span>
                        <span className="line-clamp-1 font-semibold text-[#0F1D3D]">
                            {activity.title}
                        </span>
                    </nav>

                    <div className="mt-5 flex flex-wrap items-center gap-2.5 text-xs">
                        <span
                            className={`rounded-md px-3 py-1 font-semibold shadow-xs ${
                                isUpcoming
                                    ? 'bg-[#2750B4] text-white'
                                    : 'border border-slate-300/80 bg-white/95 text-[#0F1D3D]'
                            }`}
                        >
                            {isUpcoming ? 'Akan Datang' : 'Selesai'}
                        </span>
                        <span className="rounded-md border border-[#2750B4]/20 bg-white/95 px-3 py-1 font-semibold text-[#2750B4] shadow-xs">
                            {activity.category}
                        </span>
                        {safeSourceUrl && (
                            <a
                                href={safeSourceUrl}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex items-center gap-1.5 rounded-md border border-[#2750B4]/20 bg-white/95 px-3 py-1 text-xs font-semibold text-[#2750B4] shadow-xs transition-colors hover:bg-[#EAF0FF]"
                            >
                                <span>Sumber: {activity.sourceName}</span>
                                <ExternalLink className="h-3.5 w-3.5" />
                            </a>
                        )}
                    </div>

                    <h1 className="mt-4 max-w-4xl text-2xl leading-[1.2] font-bold tracking-[-0.02em] text-[#0F1D3D] sm:text-4xl">
                        {activity.title}
                    </h1>

                    {/* Ringkasan Metadata Tanggal, Waktu, Lokasi */}
                    <div className="mt-7 grid grid-cols-1 gap-4 rounded-xl border border-[#C7D7FA] bg-white/95 p-5 shadow-xs sm:grid-cols-2 lg:grid-cols-4">
                        <div className="flex items-start gap-3">
                            <Calendar className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                            <div>
                                <p className="text-[11px] font-semibold text-slate-500 uppercase">
                                    Tanggal
                                </p>
                                <p className="mt-0.5 text-xs font-bold text-[#1B2434]">
                                    {activity.dateLabel}
                                </p>
                            </div>
                        </div>

                        <div className="flex items-start gap-3">
                            <Clock className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                            <div>
                                <p className="text-[11px] font-semibold text-slate-500 uppercase">
                                    Waktu
                                </p>
                                <p className="mt-0.5 text-xs font-bold text-[#1B2434]">
                                    {activity.time}
                                </p>
                            </div>
                        </div>

                        <div className="flex items-start gap-3">
                            <MapPin className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                            <div>
                                <p className="text-[11px] font-semibold text-slate-500 uppercase">
                                    Lokasi
                                </p>
                                <p className="mt-0.5 text-xs font-bold text-[#1B2434]">
                                    {activity.location}
                                </p>
                            </div>
                        </div>

                        <div className="flex items-start gap-3">
                            <Users className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                            <div>
                                <p className="text-[11px] font-semibold text-slate-500 uppercase">
                                    Penyelenggara
                                </p>
                                <p className="mt-0.5 text-xs font-bold text-[#1B2434]">
                                    {activity.organizer}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {/* Foto Utama, Deskripsi & Galeri Dokumentasi */}
            <PublicSection tone="white">
                <div className="mx-auto max-w-4xl">
                    {activity.image && (
                        <figure className="mb-10">
                            <div className="overflow-hidden rounded-xl border border-slate-200 bg-slate-100">
                                <img
                                    src={activity.image}
                                    alt={activity.title}
                                    className="aspect-[16/9] w-full object-cover"
                                />
                            </div>
                            {activity.imageAttribution && (
                                <figcaption className="mt-3 text-xs leading-relaxed text-slate-500">
                                    {activity.imageAttribution}{' '}
                                    {activity.imageSourceUrl && (
                                        <a
                                            href={activity.imageSourceUrl}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            className="font-semibold text-[#2750B4] hover:underline"
                                        >
                                            Detail lisensi sumber
                                        </a>
                                    )}
                                </figcaption>
                            )}
                        </figure>
                    )}

                    <div className="mx-auto max-w-3xl">
                        <p className="border-l-2 border-[#2750B4] pl-4 text-base leading-relaxed font-medium text-[#1B2434] sm:text-lg">
                            {activity.summary}
                        </p>

                        {activity.descriptionHtml ? (
                            <div
                                className="mt-7 space-y-5 text-sm leading-[1.85] text-slate-700 sm:text-base [&_a]:font-medium [&_a]:text-[#2750B4] [&_a]:underline [&_blockquote]:border-l-2 [&_blockquote]:border-[#2750B4] [&_blockquote]:pl-4 [&_blockquote]:text-slate-600 [&_blockquote]:italic [&_h2]:mt-6 [&_h2]:mb-2 [&_h2]:text-xl [&_h2]:font-bold [&_h2]:text-[#0F1D3D] [&_h3]:mt-5 [&_h3]:mb-2 [&_h3]:text-lg [&_h3]:font-semibold [&_h3]:text-[#0F1D3D] [&_li]:mb-1.5 [&_ol]:list-decimal [&_ol]:pl-5 [&_p]:mb-5 [&_p:last-child]:mb-0 [&_ul]:list-disc [&_ul]:pl-5"
                                dangerouslySetInnerHTML={{
                                    __html: activity.descriptionHtml,
                                }}
                            />
                        ) : (
                            <div className="mt-7 space-y-5 text-sm leading-[1.85] text-slate-700 sm:text-base">
                                {(activity.description ?? []).map(
                                    (paragraph, idx) => (
                                        <p key={idx}>{paragraph}</p>
                                    ),
                                )}
                            </div>
                        )}

                        {safeSourceUrl && (
                            <div className="mt-10 rounded-xl border border-[#2750B4]/20 bg-[#F7F8FA] p-5 text-xs leading-relaxed text-slate-600">
                                <p className="font-semibold text-[#1B2434]">
                                    Referensi Sumber Kegiatan
                                </p>
                                <p className="mt-1">
                                    Informasi pelaksanaan kegiatan ini bersumber
                                    dari{' '}
                                    <span className="font-semibold text-[#1B2434]">
                                        {activity.sourceName ??
                                            'Sumber Resmi Desa Pepe'}
                                    </span>
                                    . Lihat laporan asli melalui{' '}
                                    <a
                                        href={safeSourceUrl}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="inline-flex items-center gap-1 font-semibold text-[#2750B4] hover:underline"
                                    >
                                        tautan sumber publikasi
                                        <ExternalLink className="h-3 w-3" />
                                    </a>
                                    .
                                </p>
                            </div>
                        )}

                        <div className="mt-8 border-t border-slate-200 pt-6">
                            <Link
                                href={kegiatanIndex()}
                                className="inline-flex items-center gap-2 rounded-md border border-slate-300 bg-white px-5 py-2.5 text-xs font-semibold text-[#1B2434] transition-colors hover:border-[#2750B4] hover:text-[#2750B4]"
                            >
                                <ArrowLeft className="h-4 w-4" />
                                Kembali ke Daftar Kegiatan
                            </Link>
                        </div>
                    </div>
                </div>
            </PublicSection>

            {/* Rekomendasi Kegiatan Lainnya */}
            <PublicSection tone="offWhite" bordered={false}>
                <div className="flex flex-col justify-between gap-3 border-b border-slate-200 pb-5 sm:flex-row sm:items-end">
                    <div>
                        <p className="text-xs font-semibold tracking-[0.16em] text-[#2750B4] uppercase">
                            Agenda Terkait
                        </p>
                        <h2 className="mt-1.5 text-xl font-bold tracking-tight text-[#1B2434] sm:text-2xl">
                            Rekomendasi Kegiatan Lainnya
                        </h2>
                    </div>
                    <Link
                        href={kegiatanIndex()}
                        className="inline-flex items-center gap-1 text-xs font-semibold text-[#2750B4] hover:text-[#1B2434]"
                    >
                        Lihat Semua Kegiatan
                        <ArrowRight className="h-3.5 w-3.5" />
                    </Link>
                </div>

                <div className="mt-8 grid grid-cols-1 gap-6 md:grid-cols-3">
                    {relatedActivities.map((item) => (
                        <article
                            key={item.id}
                            className="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 shadow-xs transition-shadow hover:shadow-md"
                        >
                            <div>
                                <div className="flex items-start gap-3.5">
                                    <div className="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-lg bg-[#EAF0FF] text-[#2750B4]">
                                        <span className="text-lg leading-none font-bold">
                                            {item.dayNumber}
                                        </span>
                                        <span className="mt-0.5 text-[10px] font-bold uppercase">
                                            {item.monthShort}
                                        </span>
                                    </div>
                                    <div>
                                        <span
                                            className={`inline-block rounded px-2 py-0.5 text-[10px] font-semibold ${
                                                item.status === 'akan_datang'
                                                    ? 'bg-[#EAF0FF] text-[#2750B4]'
                                                    : 'bg-slate-100 text-slate-700'
                                            }`}
                                        >
                                            {item.status === 'akan_datang'
                                                ? 'Akan Datang'
                                                : 'Selesai'}
                                        </span>
                                        <h3 className="mt-1.5 text-sm leading-snug font-bold text-[#1B2434]">
                                            <Link
                                                href={kegiatanShow(item.slug)}
                                                className="transition-colors hover:text-[#2750B4]"
                                            >
                                                {item.title}
                                            </Link>
                                        </h3>
                                    </div>
                                </div>

                                <p className="mt-3 line-clamp-2 text-xs leading-relaxed text-slate-600">
                                    {item.summary}
                                </p>
                            </div>

                            <div className="mt-4 border-t border-slate-100 pt-3">
                                <Link
                                    href={kegiatanShow(item.slug)}
                                    className="inline-flex items-center gap-1 text-xs font-semibold text-[#2750B4] hover:text-[#1B2434]"
                                >
                                    Lihat Detail
                                    <ArrowRight className="h-3.5 w-3.5" />
                                </Link>
                            </div>
                        </article>
                    ))}
                </div>
            </PublicSection>
        </>
    );
}
