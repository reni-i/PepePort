import { Head, Link } from '@inertiajs/react';
import { CheckCircle2, ArrowRight, Calendar, Clock } from 'lucide-react';
import { useMemo, useState } from 'react';
import {
    EmptyState,
    FilterBar,
    NewsCardVisual,
    SearchBar,
    SubpageHeader,
    type FilterOption,
} from '@/components/public';
import { newsCategories, type NewsArticle } from '@/data/berita';
import { PublicSection } from '@/layouts/public-layout';
import { home } from '@/routes';
import { show as beritaShow } from '@/routes/berita';

const INITIAL_VISIBLE_COUNT = 3;

interface BeritaIndexProps {
    articles?: NewsArticle[];
    categories?: string[];
}

export default function BeritaIndex({
    articles = [],
    categories = newsCategories,
}: BeritaIndexProps) {
    const [searchQuery, setSearchQuery] = useState('');
    const [activeCategory, setActiveCategory] = useState<string>('Semua');
    const [visibleCount, setVisibleCount] = useState(INITIAL_VISIBLE_COUNT);

    const featuredArticle = useMemo(
        () => articles.find((article) => article.featured) ?? articles[0],
        [articles],
    );

    const isFiltering = searchQuery.trim() !== '' || activeCategory !== 'Semua';

    const categoryOptions: FilterOption[] = useMemo(
        () =>
            categories.map((category) => ({
                value: category,
                label: category,
                count:
                    category === 'Semua'
                        ? articles.length
                        : articles.filter((item) => item.category === category)
                              .length,
            })),
        [articles, categories],
    );

    const filteredArticles: NewsArticle[] = useMemo(() => {
        const query = searchQuery.trim().toLowerCase();

        return articles.filter((article) => {
            if (
                !isFiltering &&
                featuredArticle &&
                article.id === featuredArticle.id
            ) {
                return false;
            }

            const matchesCategory =
                activeCategory === 'Semua' ||
                article.category === activeCategory;
            const matchesQuery =
                query === '' ||
                article.title.toLowerCase().includes(query) ||
                article.excerpt.toLowerCase().includes(query) ||
                article.category.toLowerCase().includes(query) ||
                article.sourceName.toLowerCase().includes(query);

            return matchesCategory && matchesQuery;
        });
    }, [activeCategory, articles, featuredArticle, isFiltering, searchQuery]);

    const visibleArticles = filteredArticles.slice(0, visibleCount);
    const remainingCount = filteredArticles.length - visibleArticles.length;

    const handleSearchChange = (value: string) => {
        setSearchQuery(value);
        setVisibleCount(INITIAL_VISIBLE_COUNT);
    };

    const handleCategoryChange = (value: string) => {
        setActiveCategory(value);
        setVisibleCount(INITIAL_VISIBLE_COUNT);
    };

    const handleResetFilters = () => {
        setSearchQuery('');
        setActiveCategory('Semua');
        setVisibleCount(INITIAL_VISIBLE_COUNT);
    };

    return (
        <>
            <Head title="Berita & Informasi Desa" />

            <SubpageHeader
                breadcrumbs={[
                    { label: 'Beranda', href: home() },
                    { label: 'Berita' },
                ]}
                variant="news"
                label="PORTAL INFORMASI DESA"
                title="Berita & Informasi Desa"
                description="Kumpulan pengumuman, liputan kegiatan masyarakat, panduan layanan, serta informasi ekonomi lokal Desa Pepe dalam satu portal yang terstruktur."
            >
                <span className="inline-flex items-center gap-1.5 rounded-md border border-[#2750B4]/20 bg-white/95 px-3 py-1.5 text-[11px] font-semibold text-[#2750B4] shadow-xs">
                    <CheckCircle2 className="h-3.5 w-3.5 shrink-0" />
                    <span>{articles.length} Berita Terverifikasi</span>
                </span>
            </SubpageHeader>

            {/* Featured News — Editorial Split Layout (tampil saat tidak sedang filter/cari) */}
            {!isFiltering && featuredArticle && (
                <PublicSection tone="white">
                    <div className="mb-6 flex items-center justify-between">
                        <span className="text-xs font-semibold tracking-[0.16em] text-[#2750B4] uppercase">
                            Sorotan Utama
                        </span>
                        <span className="text-xs text-slate-500">
                            Sumber: {featuredArticle.sourceName}
                        </span>
                    </div>

                    {featuredArticle.image ? (
                        <article className="grid grid-cols-1 items-center gap-8 lg:grid-cols-12 lg:gap-12">
                            <Link
                                href={beritaShow(featuredArticle.slug)}
                                className="group relative overflow-hidden rounded-lg border border-slate-200 bg-slate-100 lg:col-span-7"
                            >
                                <img
                                    src={featuredArticle.image}
                                    alt={featuredArticle.title}
                                    className="aspect-[16/10] w-full object-cover transition-transform duration-500 group-hover:scale-[1.02]"
                                />
                                {featuredArticle.imageAttribution && (
                                    <span className="pointer-events-none absolute bottom-2.5 left-2.5 rounded-md bg-slate-900/75 px-2.5 py-0.5 text-[10px] font-medium text-white/95 backdrop-blur-xs">
                                        Foto ilustrasi kegiatan sejenis
                                    </span>
                                )}
                            </Link>

                            <div className="lg:col-span-5">
                                <div className="flex flex-wrap items-center gap-2.5 text-xs">
                                    <span className="rounded-md bg-[#EAF0FF] px-2.5 py-1 font-semibold text-[#2750B4]">
                                        {featuredArticle.category}
                                    </span>
                                    <span className="flex items-center gap-1 text-slate-500">
                                        <Calendar className="h-3.5 w-3.5" />
                                        {featuredArticle.publishedAt}
                                    </span>
                                </div>

                                <h2 className="mt-4 text-2xl leading-snug font-bold tracking-tight text-[#1B2434] sm:text-3xl">
                                    <Link
                                        href={beritaShow(featuredArticle.slug)}
                                        className="transition-colors hover:text-[#2750B4]"
                                    >
                                        {featuredArticle.title}
                                    </Link>
                                </h2>

                                <p className="mt-3 text-sm leading-relaxed text-slate-600 sm:text-base">
                                    {featuredArticle.excerpt}
                                </p>

                                <div className="mt-6 flex items-center justify-between border-t border-slate-200 pt-5">
                                    <span className="flex items-center gap-1.5 text-xs text-slate-500">
                                        <Clock className="h-3.5 w-3.5 text-[#2750B4]" />
                                        {featuredArticle.readTime}
                                    </span>

                                    <Link
                                        href={beritaShow(featuredArticle.slug)}
                                        className="inline-flex items-center gap-1.5 rounded-md bg-[#2750B4] px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-[#1E3F91]"
                                    >
                                        Baca Selengkapnya
                                        <ArrowRight className="h-3.5 w-3.5" />
                                    </Link>
                                </div>
                            </div>
                        </article>
                    ) : (
                        <article className="rounded-xl border border-slate-200 bg-[#F7F8FA]/70 p-6 sm:p-8">
                            <div className="flex flex-wrap items-center gap-2.5 text-xs">
                                <span className="rounded-md bg-[#EAF0FF] px-2.5 py-1 font-semibold text-[#2750B4]">
                                    {featuredArticle.category}
                                </span>
                                <span className="flex items-center gap-1 text-slate-500">
                                    <Calendar className="h-3.5 w-3.5" />
                                    {featuredArticle.publishedAt}
                                </span>
                            </div>

                            <h2 className="mt-4 max-w-3xl text-2xl leading-snug font-bold tracking-tight text-[#1B2434] sm:text-3xl">
                                <Link
                                    href={beritaShow(featuredArticle.slug)}
                                    className="transition-colors hover:text-[#2750B4]"
                                >
                                    {featuredArticle.title}
                                </Link>
                            </h2>

                            <p className="mt-3 max-w-3xl text-sm leading-relaxed text-slate-600 sm:text-base">
                                {featuredArticle.excerpt}
                            </p>

                            <div className="mt-6 flex flex-wrap items-center justify-between gap-4 border-t border-slate-200 pt-5">
                                <span className="flex items-center gap-1.5 text-xs text-slate-500">
                                    <Clock className="h-3.5 w-3.5 text-[#2750B4]" />
                                    {featuredArticle.readTime}
                                </span>

                                <Link
                                    href={beritaShow(featuredArticle.slug)}
                                    className="inline-flex items-center gap-1.5 rounded-md bg-[#2750B4] px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-[#1E3F91]"
                                >
                                    Baca Selengkapnya
                                    <ArrowRight className="h-3.5 w-3.5" />
                                </Link>
                            </div>
                        </article>
                    )}
                </PublicSection>
            )}

            {/* Daftar Berita + Pencarian & Filter */}
            <PublicSection tone="offWhite" bordered={false}>
                <div className="flex flex-col gap-5 border-b border-slate-200 pb-6 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h2 className="text-xl font-bold tracking-tight text-[#1B2434] sm:text-2xl">
                            {isFiltering
                                ? 'Hasil Pencarian Berita'
                                : 'Berita & Pengumuman Terbaru'}
                        </h2>
                        <p className="mt-1 text-xs text-slate-500 sm:text-sm">
                            Menampilkan {visibleArticles.length} dari{' '}
                            {filteredArticles.length} berita terverifikasi.
                        </p>
                    </div>

                    <div className="w-full lg:max-w-md">
                        <SearchBar
                            value={searchQuery}
                            onChange={handleSearchChange}
                            placeholder="Cari judul atau topik berita..."
                            ariaLabel="Cari berita desa"
                        />
                    </div>
                </div>

                <div className="mt-6">
                    <FilterBar
                        options={categoryOptions}
                        activeValue={activeCategory}
                        onChange={handleCategoryChange}
                        ariaLabel="Filter kategori berita"
                    />
                </div>

                {visibleArticles.length === 0 ? (
                    <div className="mt-10">
                        <EmptyState
                            title="Berita tidak ditemukan"
                            description="Tidak ada berita yang sesuai dengan kata kunci atau kategori yang Anda pilih."
                            actionLabel="Reset Pencarian & Filter"
                            onAction={handleResetFilters}
                        />
                    </div>
                ) : (
                    <>
                        <div className="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                            {visibleArticles.map((article) => (
                                <article
                                    key={article.id}
                                    className="group flex flex-col justify-between overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs transition-shadow hover:shadow-md"
                                >
                                    <div>
                                        <NewsCardVisual article={article} />

                                        <div className="p-5 sm:p-6">
                                            <div className="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                                <span className="rounded-md bg-[#EAF0FF] px-2.5 py-0.5 font-semibold text-[#2750B4]">
                                                    {article.category}
                                                </span>
                                                <span className="text-slate-500">
                                                    {article.publishedAt}
                                                </span>
                                            </div>

                                            <h3 className="mt-3 text-base leading-snug font-bold text-[#1B2434] transition-colors group-hover:text-[#2750B4] sm:text-lg">
                                                <Link
                                                    href={beritaShow(
                                                        article.slug,
                                                    )}
                                                >
                                                    {article.title}
                                                </Link>
                                            </h3>

                                            <p className="mt-2 line-clamp-3 text-xs leading-relaxed text-slate-600 sm:text-sm">
                                                {article.excerpt}
                                            </p>
                                        </div>
                                    </div>

                                    <div className="flex items-center justify-between border-t border-slate-100 px-5 py-3.5 sm:px-6">
                                        <span className="text-[11px] text-slate-500">
                                            {article.readTime}
                                        </span>
                                        <Link
                                            href={beritaShow(article.slug)}
                                            className="inline-flex items-center gap-1 text-xs font-semibold text-[#2750B4] hover:text-[#1B2434]"
                                        >
                                            Baca Artikel
                                            <ArrowRight className="h-3.5 w-3.5" />
                                        </Link>
                                    </div>
                                </article>
                            ))}
                        </div>

                        {remainingCount > 0 && (
                            <div className="mt-10 flex justify-center">
                                <button
                                    type="button"
                                    onClick={() =>
                                        setVisibleCount((prev) => prev + 3)
                                    }
                                    className="inline-flex items-center gap-2 rounded-md border border-[#2750B4] bg-white px-6 py-3 text-xs font-semibold text-[#2750B4] transition-colors hover:bg-[#EAF0FF]"
                                >
                                    Muat Lebih Banyak ({remainingCount} artikel
                                    lainnya)
                                </button>
                            </div>
                        )}
                    </>
                )}

                <div className="mt-12 rounded-xl border border-slate-200 bg-white p-5 text-xs leading-relaxed text-slate-600 sm:p-6">
                    <p className="font-semibold text-[#1B2434]">
                        Keterangan Sumber Berita
                    </p>
                    <p className="mt-1">
                        Ringkasan berita disusun secara proporsional dari
                        publikasi website resmi Pemerintah Desa Pepe (
                        <a
                            href="https://pepe-sedati.desa.id/"
                            target="_blank"
                            rel="noopener noreferrer"
                            className="font-semibold text-[#2750B4] hover:underline"
                        >
                            pepe-sedati.desa.id
                        </a>
                        ) dan media lokal terverifikasi. Foto sampul yang
                        ditampilkan merupakan foto ilustrasi kegiatan sejenis
                        berlisensi CC BY-SA 4.0 (Wikimedia Commons); kredit
                        fotografer dan tautan publikasi asli tercantum di setiap
                        halaman detail berita.
                    </p>
                </div>
            </PublicSection>
        </>
    );
}
