import { Head, Link, router } from '@inertiajs/react';
import { ArrowRight, ExternalLink, MapPin, Phone, Store } from 'lucide-react';
import { useEffect, useState } from 'react';
import {
    EmptyState,
    FilterBar,
    Pagination,
    SearchBar,
    SubpageHeader,
    UmkmCategoryVisual,
    safeExternalHttpUrl,
    type FilterOption,
} from '@/components/public';
import { PublicSection } from '@/layouts/public-layout';
import { home } from '@/routes';
import { index as umkmIndex, show as umkmShow } from '@/routes/umkm';
import type { PublicUmkmIndexProps } from '@/types';

export default function UmkmIndex({
    umkms,
    categories,
    categoryCounts,
    filters,
}: PublicUmkmIndexProps) {
    const [searchInput, setSearchInput] = useState(filters.search);

    useEffect(() => {
        setSearchInput(filters.search);
    }, [filters.search]);

    const hasActiveFilters =
        filters.search !== '' || filters.category !== 'all';
    const hasAnyPublishedUmkm = (categoryCounts.all ?? umkms.total) > 0;

    const visitCatalog = (next: { search?: string; category?: string }) => {
        const mergedSearch =
            next.search !== undefined ? next.search : filters.search;
        const mergedCategory =
            next.category !== undefined ? next.category : filters.category;

        const query: Record<string, string> = {};

        if (mergedSearch.trim() !== '') {
            query.search = mergedSearch.trim();
        }

        if (mergedCategory !== '' && mergedCategory !== 'all') {
            query.category = mergedCategory;
        }

        router.get(umkmIndex.url(), query, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handleSearchChange = (value: string) => {
        setSearchInput(value);

        if (value === '' && filters.search !== '') {
            visitCatalog({ search: '' });
        }
    };

    const handleReset = () => {
        setSearchInput('');
        router.get(
            umkmIndex.url(),
            {},
            {
                preserveState: true,
                preserveScroll: true,
            },
        );
    };

    const categoryOptions: FilterOption[] = [
        {
            value: 'all',
            label: 'Semua',
            count: categoryCounts.all ?? umkms.total,
        },
        ...categories.map((category) => ({
            value: category,
            label: category,
            count: categoryCounts[category] ?? 0,
        })),
    ];

    return (
        <>
            <Head title="Katalog UMKM Desa Pepe" />

            {/* A. Header */}
            <SubpageHeader
                breadcrumbs={[
                    { label: 'Beranda', href: home() },
                    { label: 'Katalog UMKM' },
                ]}
                variant="umkm"
                label="DIREKTORI EKONOMI WARGA"
                title="Produk & Usaha Warga Desa Pepe"
                description="Direktori usaha mikro, kecil, dan menengah masyarakat Desa Pepe, Kecamatan Sedati, Kabupaten Sidoarjo yang telah melalui verifikasi Pemerintah Desa."
            >
                <span className="inline-flex items-center gap-1.5 rounded-md border border-[#2750B4]/20 bg-white/95 px-3 py-1.5 text-[11px] font-semibold text-[#2750B4] shadow-xs">
                    <Store className="h-3.5 w-3.5 shrink-0" />
                    <span>{umkms.total} UMKM Terverifikasi</span>
                </span>
            </SubpageHeader>

            {/* B. Pencarian, Filter Kategori & Direktori UMKM */}
            <PublicSection tone="offWhite">
                <div className="flex flex-col gap-5 border-b border-slate-200 pb-6 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h2 className="text-xl font-bold tracking-tight text-[#1B2434] sm:text-2xl">
                            {hasActiveFilters
                                ? 'Hasil Pencarian UMKM'
                                : 'Direktori UMKM Terverifikasi'}
                        </h2>
                        <p className="mt-1 text-xs text-slate-500 sm:text-sm">
                            Cari berdasarkan nama usaha, deskripsi singkat, atau
                            alamat wilayah Desa Pepe.
                        </p>
                    </div>

                    <div className="w-full lg:max-w-md">
                        <SearchBar
                            value={searchInput}
                            onChange={handleSearchChange}
                            onSubmit={(value) =>
                                visitCatalog({ search: value })
                            }
                            buttonLabel="Cari"
                            placeholder="Cari nama usaha atau alamat..."
                            ariaLabel="Cari katalog UMKM"
                        />
                    </div>
                </div>

                <div className="mt-6">
                    <FilterBar
                        options={categoryOptions}
                        activeValue={filters.category}
                        onChange={(category) => visitCatalog({ category })}
                        ariaLabel="Filter kategori UMKM"
                    />
                </div>

                {!hasAnyPublishedUmkm && !hasActiveFilters ? (
                    <div className="mt-10">
                        <EmptyState
                            icon={Store}
                            title="Katalog UMKM Desa Pepe Sedang Disiapkan"
                            description="Belum ada pelaku usaha UMKM terverifikasi resmi yang ditayangkan. Data usaha warga akan ditampilkan setelah proses pendataan dan verifikasi Pemerintah Desa Pepe selesai."
                        />
                    </div>
                ) : umkms.data.length === 0 ? (
                    <div className="mt-10">
                        <EmptyState
                            title="Usaha UMKM tidak ditemukan"
                            description="Tidak ada UMKM terverifikasi yang sesuai dengan kata kunci atau kategori yang Anda pilih."
                            actionLabel="Reset Pencarian & Filter"
                            onAction={handleReset}
                        />
                    </div>
                ) : (
                    <>
                        <div className="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                            {umkms.data.map((item) => {
                                const mapsUrl = safeExternalHttpUrl(
                                    item.google_maps_url,
                                );
                                const summaryText =
                                    item.short_description ?? item.description;

                                return (
                                    <article
                                        key={item.id}
                                        className="group flex flex-col justify-between overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs transition-shadow hover:shadow-md"
                                    >
                                        <div>
                                            <Link
                                                href={umkmShow(item.slug)}
                                                className="block overflow-hidden"
                                            >
                                                <UmkmCategoryVisual
                                                    category={item.category}
                                                    slug={item.slug}
                                                    imageUrl={item.image_url}
                                                    isIllustration={
                                                        item.is_image_illustration
                                                    }
                                                    alt={item.name}
                                                    variant="card"
                                                    className="transition-transform duration-300 group-hover:scale-[1.02]"
                                                />
                                            </Link>

                                            <div className="p-5 sm:p-6">
                                                <div className="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                                    <span className="rounded-md bg-[#EAF0FF] px-2.5 py-0.5 font-semibold text-[#2750B4]">
                                                        {item.category}
                                                    </span>
                                                    {item.is_contact_public &&
                                                        item.public_contact && (
                                                            <span className="inline-flex items-center gap-1 font-medium text-emerald-700">
                                                                <Phone className="h-3 w-3" />
                                                                Kontak Publik
                                                            </span>
                                                        )}
                                                </div>

                                                <h3 className="mt-3 text-base leading-snug font-bold text-[#1B2434] transition-colors group-hover:text-[#2750B4] sm:text-lg">
                                                    <Link
                                                        href={umkmShow(
                                                            item.slug,
                                                        )}
                                                    >
                                                        {item.name}
                                                    </Link>
                                                </h3>

                                                {summaryText && (
                                                    <p className="mt-2 line-clamp-3 text-xs leading-relaxed text-slate-600 sm:text-sm">
                                                        {summaryText}
                                                    </p>
                                                )}
                                            </div>
                                        </div>

                                        <div className="space-y-2.5 border-t border-slate-100 px-5 py-3.5 sm:px-6">
                                            {item.address && (
                                                <p className="flex items-start gap-1.5 text-[11px] leading-relaxed text-slate-500">
                                                    <MapPin className="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#2750B4]" />
                                                    <span className="line-clamp-2">
                                                        {item.address}
                                                    </span>
                                                </p>
                                            )}

                                            <div className="flex items-center justify-between gap-3">
                                                {mapsUrl ? (
                                                    <a
                                                        href={mapsUrl}
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        className="inline-flex items-center gap-1 text-[11px] font-medium text-slate-500 transition-colors hover:text-[#2750B4]"
                                                    >
                                                        <span>Buka Peta</span>
                                                        <ExternalLink className="h-3 w-3" />
                                                    </a>
                                                ) : (
                                                    <span className="text-[11px] text-slate-400">
                                                        Wilayah Desa Pepe
                                                    </span>
                                                )}

                                                <Link
                                                    href={umkmShow(item.slug)}
                                                    className="inline-flex items-center gap-1 text-xs font-semibold text-[#2750B4] hover:text-[#1B2434]"
                                                >
                                                    Lihat Profil
                                                    <ArrowRight className="h-3.5 w-3.5" />
                                                </Link>
                                            </div>
                                        </div>
                                    </article>
                                );
                            })}
                        </div>

                        <div className="mt-8 overflow-hidden rounded-xl border border-slate-200 bg-white">
                            <Pagination
                                links={umkms.links}
                                from={umkms.from}
                                to={umkms.to}
                                total={umkms.total}
                                itemLabel="UMKM terverifikasi"
                            />
                        </div>
                    </>
                )}
            </PublicSection>

            {/* C. Informasi Pendataan Pelaku UMKM */}
            <PublicSection tone="white" bordered={false}>
                <div className="rounded-xl bg-[#0F1D3D] p-7 text-white sm:p-10">
                    <div className="grid grid-cols-1 items-center gap-8 lg:grid-cols-12">
                        <div className="lg:col-span-8">
                            <div className="inline-flex items-center gap-2 rounded-md bg-white/10 px-3 py-1 text-[11px] font-semibold tracking-wider text-[#EAF0FF] uppercase">
                                <Store className="h-3.5 w-3.5" />
                                Informasi untuk Pelaku UMKM Desa Pepe
                            </div>
                            <h2 className="mt-4 text-2xl font-bold tracking-tight sm:text-3xl">
                                Ingin Usaha Anda Tampil di Katalog PepePort?
                            </h2>
                            <p className="mt-3 max-w-2xl text-sm leading-relaxed text-slate-300 sm:text-base">
                                Ruang katalog ini disiapkan untuk membantu
                                promosi produk dan jasa pelaku UMKM warga Desa
                                Pepe. Pencantuman usaha dilakukan setelah lokasi
                                wilayah Desa Pepe dan kesediaan kontak
                                dikonfirmasi oleh Pemerintah Desa Pepe.
                            </p>
                        </div>

                        <div className="lg:col-span-4 lg:text-right">
                            <div className="inline-block rounded-lg border border-white/15 bg-white/5 p-5 text-left">
                                <p className="text-xs font-semibold text-[#AFC8FF] uppercase">
                                    Verifikasi Pemerintah Desa
                                </p>
                                <p className="mt-1.5 text-xs leading-relaxed text-slate-200">
                                    Hanya usaha yang terverifikasi berada di
                                    Desa Pepe dan disetujui aktif yang
                                    ditampilkan pada katalog ini.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </PublicSection>
        </>
    );
}
