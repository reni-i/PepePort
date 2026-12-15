import { Link } from '@inertiajs/react';
import { ArrowRight, ArrowUpRight, MapPin, Store } from 'lucide-react';
import { EmptyState, UmkmCategoryVisual } from '@/components/public';
import { index as umkmIndex, show as umkmShow } from '@/routes/umkm';
import type { PublicUmkmItem } from '@/types';

interface UmkmSectionProps {
    umkms: PublicUmkmItem[];
}

export default function UmkmSection({ umkms }: UmkmSectionProps) {
    const previewItems = umkms.slice(0, 4);

    return (
        <section id="umkm" className="bg-white py-12 sm:py-24">
            <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                {/* Editorial Header */}
                <div className="flex flex-col justify-between gap-4 border-b border-slate-200 pb-5 sm:flex-row sm:items-end sm:gap-6 sm:pb-6">
                    <div>
                        <p className="text-xs font-semibold tracking-[0.16em] text-[#2750B4] uppercase">
                            Direktori Ekonomi Warga
                        </p>
                        <h2 className="mt-2 text-2xl font-bold tracking-tight text-[#0F1D3D] sm:text-4xl">
                            Etalase Produk UMKM
                        </h2>
                        <p className="mt-2 max-w-xl text-sm text-slate-600">
                            Direktori usaha mikro, kecil, dan menengah
                            masyarakat Desa Pepe yang telah terverifikasi resmi
                            oleh Pemerintah Desa.
                        </p>
                    </div>

                    <Link
                        href={umkmIndex()}
                        className="inline-flex shrink-0 items-center gap-1.5 text-xs font-semibold text-[#2750B4] transition-colors hover:text-[#0F1D3D]"
                    >
                        Lihat Katalog Lengkap UMKM
                        <ArrowRight className="h-3.5 w-3.5" />
                    </Link>
                </div>

                {previewItems.length === 0 ? (
                    <div className="mt-7 sm:mt-10">
                        <EmptyState
                            icon={Store}
                            title="Katalog UMKM Terverifikasi Belum Tersedia"
                            description="Data pelaku usaha UMKM Desa Pepe saat ini masih dalam proses pendataan dan verifikasi resmi Pemerintah Desa sebelum ditayangkan."
                        />
                    </div>
                ) : (
                    <>
                        <div className="mt-7 grid grid-cols-1 gap-5 sm:mt-10 sm:grid-cols-2 sm:gap-x-6 sm:gap-y-10 lg:grid-cols-4">
                            {previewItems.map((item, index) => {
                                const summaryText =
                                    item.short_description ?? item.description;

                                return (
                                    <article
                                        key={item.id}
                                        className={`group flex-col justify-between overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs transition-shadow hover:shadow-md ${
                                            index >= 2
                                                ? 'hidden sm:flex'
                                                : 'flex'
                                        }`}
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
                                                    variant="compact"
                                                    className="transition-transform duration-300 group-hover:scale-[1.03]"
                                                />
                                            </Link>

                                            <div className="p-4">
                                                <p className="text-[11px] font-semibold tracking-wider text-[#2750B4] uppercase">
                                                    {item.category}
                                                </p>

                                                <h3 className="mt-1.5 text-base font-bold text-[#0F1D3D] transition-colors group-hover:text-[#2750B4]">
                                                    <Link
                                                        href={umkmShow(
                                                            item.slug,
                                                        )}
                                                    >
                                                        {item.name}
                                                    </Link>
                                                </h3>

                                                {summaryText && (
                                                    <p className="mt-1.5 line-clamp-2 text-xs leading-relaxed text-slate-600 sm:line-clamp-3">
                                                        {summaryText}
                                                    </p>
                                                )}
                                            </div>
                                        </div>

                                        <div className="flex items-center justify-between gap-2 border-t border-slate-100 px-4 py-3">
                                            <span className="flex min-w-0 items-center gap-1 text-[11px] text-slate-500">
                                                <MapPin className="h-3.5 w-3.5 shrink-0 text-[#2750B4]" />
                                                <span className="truncate">
                                                    {item.address ??
                                                        'Desa Pepe'}
                                                </span>
                                            </span>
                                            <Link
                                                href={umkmShow(item.slug)}
                                                className="inline-flex shrink-0 items-center gap-1 text-xs font-semibold text-[#2750B4] hover:text-[#0F1D3D]"
                                            >
                                                Detail
                                                <ArrowUpRight className="h-3.5 w-3.5" />
                                            </Link>
                                        </div>
                                    </article>
                                );
                            })}
                        </div>

                        <div className="mt-5 sm:hidden">
                            <Link
                                href={umkmIndex()}
                                className="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-[#2750B4]/30 bg-[#F7F8FA] px-4 py-2.5 text-xs font-semibold text-[#2750B4] transition-colors hover:bg-[#EAF0FF]"
                            >
                                <span>Lihat Semua UMKM</span>
                                <ArrowRight className="h-3.5 w-3.5" />
                            </Link>
                        </div>
                    </>
                )}
            </div>
        </section>
    );
}
