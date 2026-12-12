import { Head, Link } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    Calendar,
    Clock,
    ExternalLink,
    User,
} from 'lucide-react';
import {
    EmptyState,
    NewsCardVisual,
    SubpageHeader,
    safeExternalHttpUrl,
} from '@/components/public';
import type { NewsArticle } from '@/data/berita';
import { PublicSection } from '@/layouts/public-layout';
import { home } from '@/routes';
import { index as beritaIndex, show as beritaShow } from '@/routes/berita';

interface BeritaShowProps {
    article?: NewsArticle | null;
    relatedArticles?: NewsArticle[];
}

export default function BeritaShow({
    article = null,
    relatedArticles = [],
}: BeritaShowProps) {
    if (!article) {
        return (
            <>
                <Head title="Berita Tidak Ditemukan" />
                <SubpageHeader
                    breadcrumbs={[
                        { label: 'Beranda', href: home() },
                        { label: 'Berita', href: beritaIndex() },
                        { label: 'Tidak Ditemukan' },
                    ]}
                    label="BERITA & INFORMASI"
                    title="Artikel Tidak Ditemukan"
                    description="Maaf, artikel yang Anda cari tidak tersedia atau tautannya telah berubah."
                />
                <PublicSection tone="white" bordered={false}>
                    <EmptyState
                        title="Artikel tidak tersedia"
                        description="Silakan kembali ke halaman daftar berita untuk melihat informasi dan pengumuman lainnya."
                        actionLabel="Kembali ke Daftar Berita"
                        onAction={() => {
                            window.location.href = beritaIndex.url();
                        }}
                    />
                </PublicSection>
            </>
        );
    }

    const safeSourceUrl = safeExternalHttpUrl(article.sourceUrl);

    return (
        <>
            <Head title={article.title} />

            {/* Article Header — Soft Blue Editorial Hero */}
            <section className="relative overflow-hidden border-y border-[#C7D7FA]/85 bg-gradient-to-br from-[#E8EEFC] via-[#DCE7FF]/80 to-[#EFF4FF]">
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,rgba(39,80,180,0.11)_0%,rgba(15,29,61,0.04)_46%,transparent_74%)]"
                />
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute inset-y-0 right-0 w-1/2 bg-[linear-gradient(to_right,rgba(39,80,180,0.055)_1px,transparent_1px),linear-gradient(to_bottom,rgba(39,80,180,0.055)_1px,transparent_1px)] [mask-image:radial-gradient(ellipse_at_85%_45%,black_20%,transparent_75%)] bg-[size:32px_32px]"
                />
                <div className="relative mx-auto max-w-5xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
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
                            href={beritaIndex()}
                            className="transition-colors hover:text-[#2750B4]"
                        >
                            Berita
                        </Link>
                        <span aria-hidden="true" className="text-[#2750B4]/45">
                            /
                        </span>
                        <span className="line-clamp-1 font-semibold text-[#0F1D3D]">
                            {article.title}
                        </span>
                    </nav>

                    <div className="mt-5 flex flex-wrap items-center gap-3 text-xs">
                        <span className="rounded-md border border-[#2750B4]/20 bg-white/95 px-3 py-1 font-semibold text-[#2750B4] shadow-xs">
                            {article.category}
                        </span>
                        <span className="flex items-center gap-1.5 font-medium text-[#0F1D3D]/75">
                            <Calendar className="h-3.5 w-3.5 text-[#2750B4]" />
                            {article.publishedAt}
                        </span>
                        <span className="flex items-center gap-1.5 font-medium text-[#0F1D3D]/75">
                            <Clock className="h-3.5 w-3.5 text-[#2750B4]" />
                            {article.readTime}
                        </span>
                    </div>

                    <h1 className="mt-4 text-2xl leading-[1.2] font-bold tracking-[-0.02em] text-[#0F1D3D] sm:text-4xl">
                        {article.title}
                    </h1>

                    <div className="mt-5 flex flex-wrap items-center justify-between gap-4">
                        <span className="flex items-center gap-2 text-xs font-medium text-[#0F1D3D]/80">
                            <User className="h-4 w-4 text-[#2750B4]" />
                            {article.author}
                        </span>

                        {safeSourceUrl && (
                            <a
                                href={safeSourceUrl}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex items-center gap-1.5 rounded-md border border-[#2750B4]/20 bg-white/95 px-3 py-1.5 text-xs font-semibold text-[#2750B4] shadow-xs transition-colors hover:bg-[#EAF0FF]"
                            >
                                <span>Sumber: {article.sourceName}</span>
                                <ExternalLink className="h-3.5 w-3.5" />
                            </a>
                        )}
                    </div>
                </div>
            </section>

            {/* Article Main Image & Body */}
            <PublicSection tone="white">
                <div className="mx-auto max-w-4xl">
                    {article.image && (
                        <figure className="mb-10">
                            <div className="overflow-hidden rounded-xl border border-slate-200 bg-slate-100">
                                <img
                                    src={article.image}
                                    alt={article.title}
                                    className="aspect-[16/9] w-full object-cover"
                                />
                            </div>
                            {article.imageAttribution && (
                                <figcaption className="mt-3 text-xs leading-relaxed text-slate-500">
                                    {article.imageAttribution}{' '}
                                    {article.imageSourceUrl && (
                                        <a
                                            href={article.imageSourceUrl}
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
                            {article.excerpt}
                        </p>

                        {article.contentHtml ? (
                            <div
                                className="mt-8 space-y-5 text-sm leading-[1.85] text-slate-700 sm:text-base [&_a]:font-medium [&_a]:text-[#2750B4] [&_a]:underline [&_blockquote]:border-l-2 [&_blockquote]:border-[#2750B4] [&_blockquote]:pl-4 [&_blockquote]:text-slate-600 [&_blockquote]:italic [&_h2]:mt-6 [&_h2]:mb-2 [&_h2]:text-xl [&_h2]:font-bold [&_h2]:text-[#0F1D3D] [&_h3]:mt-5 [&_h3]:mb-2 [&_h3]:text-lg [&_h3]:font-semibold [&_h3]:text-[#0F1D3D] [&_li]:mb-1.5 [&_ol]:list-decimal [&_ol]:pl-5 [&_p]:mb-5 [&_p:last-child]:mb-0 [&_ul]:list-disc [&_ul]:pl-5"
                                dangerouslySetInnerHTML={{
                                    __html: article.contentHtml,
                                }}
                            />
                        ) : (
                            <div className="mt-8 space-y-5 text-sm leading-[1.85] text-slate-700 sm:text-base">
                                {(article.content ?? []).map(
                                    (paragraph, idx) => (
                                        <p key={idx}>{paragraph}</p>
                                    ),
                                )}
                            </div>
                        )}

                        {safeSourceUrl && (
                            <div className="mt-10 rounded-xl border border-[#2750B4]/20 bg-[#F7F8FA] p-5 text-xs leading-relaxed text-slate-600">
                                <p className="font-semibold text-[#1B2434]">
                                    Referensi Publikasi Asli
                                </p>
                                <p className="mt-1">
                                    Ringkasan berita ini bersumber dari{' '}
                                    <span className="font-semibold text-[#1B2434]">
                                        {article.sourceName}
                                    </span>
                                    . Untuk membaca naskah lengkap atau melihat
                                    dokumentasi aslinya, silakan kunjungi{' '}
                                    <a
                                        href={safeSourceUrl}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="inline-flex items-center gap-1 font-semibold text-[#2750B4] hover:underline"
                                    >
                                        tautan sumber berita
                                        <ExternalLink className="h-3 w-3" />
                                    </a>
                                    .
                                </p>
                            </div>
                        )}

                        <div className="mt-10 border-t border-slate-200 pt-6">
                            <Link
                                href={beritaIndex()}
                                className="inline-flex items-center gap-2 rounded-md border border-slate-300 bg-white px-5 py-2.5 text-xs font-semibold text-[#1B2434] transition-colors hover:border-[#2750B4] hover:text-[#2750B4]"
                            >
                                <ArrowLeft className="h-4 w-4" />
                                Kembali ke Daftar Berita
                            </Link>
                        </div>
                    </div>
                </div>
            </PublicSection>

            {/* Rekomendasi Berita Lainnya */}
            <PublicSection tone="offWhite" bordered={false}>
                <div className="flex flex-col justify-between gap-3 border-b border-slate-200 pb-5 sm:flex-row sm:items-end">
                    <div>
                        <p className="text-xs font-semibold tracking-[0.16em] text-[#2750B4] uppercase">
                            Baca Juga
                        </p>
                        <h2 className="mt-1.5 text-xl font-bold tracking-tight text-[#1B2434] sm:text-2xl">
                            Rekomendasi Berita Lainnya
                        </h2>
                    </div>
                    <Link
                        href={beritaIndex()}
                        className="inline-flex items-center gap-1 text-xs font-semibold text-[#2750B4] hover:text-[#1B2434]"
                    >
                        Lihat Semua Berita
                        <ArrowRight className="h-3.5 w-3.5" />
                    </Link>
                </div>

                <div className="mt-8 grid grid-cols-1 gap-6 md:grid-cols-3">
                    {relatedArticles.map((item) => (
                        <article
                            key={item.id}
                            className="group flex flex-col justify-between overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs transition-shadow hover:shadow-md"
                        >
                            <div>
                                <NewsCardVisual article={item} />
                                <div className="p-5">
                                    <div className="flex items-center justify-between gap-2 text-[11px]">
                                        <span className="rounded-md bg-[#EAF0FF] px-2.5 py-0.5 font-semibold text-[#2750B4]">
                                            {item.category}
                                        </span>
                                        <span className="text-slate-500">
                                            {item.publishedAt}
                                        </span>
                                    </div>
                                    <h3 className="mt-3 text-base leading-snug font-bold text-[#1B2434] transition-colors group-hover:text-[#2750B4]">
                                        <Link href={beritaShow(item.slug)}>
                                            {item.title}
                                        </Link>
                                    </h3>
                                </div>
                            </div>

                            <div className="border-t border-slate-100 px-5 py-3.5">
                                <Link
                                    href={beritaShow(item.slug)}
                                    className="inline-flex items-center gap-1 text-xs font-semibold text-[#2750B4] hover:text-[#1B2434]"
                                >
                                    Baca Artikel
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
