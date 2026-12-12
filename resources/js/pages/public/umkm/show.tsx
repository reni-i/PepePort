import { Head, Link } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    ExternalLink,
    Globe,
    MapPin,
    Phone,
    Tag,
} from 'lucide-react';
import {
    SubpageHeader,
    UmkmCategoryVisual,
    safeExternalHttpUrl,
} from '@/components/public';
import { getUmkmCategoryPhoto } from '@/data/umkm-visuals';
import { PublicSection } from '@/layouts/public-layout';
import { home } from '@/routes';
import { index as umkmIndex, show as umkmShow } from '@/routes/umkm';
import type { PublicUmkmShowProps } from '@/types';

export default function UmkmShow({ umkm, relatedUmkms }: PublicUmkmShowProps) {
    const safeMapsUrl = safeExternalHttpUrl(umkm.google_maps_url);
    const safeSocialUrl = safeExternalHttpUrl(umkm.social_url);
    const umkmPhoto = getUmkmCategoryPhoto(umkm.slug);
    const uploadedImageSourceUrl = safeExternalHttpUrl(umkm.image_source_url);
    const activeAttributionText = umkm.image_url
        ? umkm.image_attribution
        : umkmPhoto
          ? `${umkmPhoto.caption} Sumber: ${umkmPhoto.attribution}`
          : null;
    const activeAttributionUrl = umkm.image_url
        ? uploadedImageSourceUrl
        : (umkmPhoto?.sourceUrl ?? null);
    const descriptionParagraphs = (umkm.description ?? '')
        .split(/\r?\n+/)
        .map((line) => line.trim())
        .filter((line) => line !== '');

    return (
        <>
            <Head title={umkm.name} />

            {/* Header Profil Usaha */}
            <SubpageHeader
                breadcrumbs={[
                    { label: 'Beranda', href: home() },
                    { label: 'Katalog UMKM', href: umkmIndex() },
                    { label: umkm.name },
                ]}
                variant="umkm"
                label={umkm.category}
                title={umkm.name}
                description={
                    umkm.short_description ??
                    'Profil UMKM warga Desa Pepe, Kecamatan Sedati, Kabupaten Sidoarjo yang telah terverifikasi resmi.'
                }
            >
                <span className="inline-flex items-center gap-1.5 rounded-md border border-[#2750B4]/20 bg-white/95 px-3 py-1.5 text-[11px] font-semibold text-[#2750B4] shadow-xs">
                    <MapPin className="h-3.5 w-3.5 shrink-0" />
                    <span>Usaha Terverifikasi • Desa Pepe</span>
                </span>
            </SubpageHeader>

            {/* Detail Usaha & Sidebar Informasi */}
            <PublicSection tone="white" bordered={relatedUmkms.length > 0}>
                <div className="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:gap-12">
                    <div className="lg:col-span-8">
                        <figure>
                            <div className="overflow-hidden rounded-xl border border-slate-200">
                                <UmkmCategoryVisual
                                    category={umkm.category}
                                    slug={umkm.slug}
                                    imageUrl={umkm.image_url}
                                    isIllustration={umkm.is_image_illustration}
                                    alt={umkm.name}
                                    variant="banner"
                                />
                            </div>
                            {activeAttributionText && (
                                <figcaption className="mt-2.5 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                                    <span>{activeAttributionText}</span>
                                    {activeAttributionUrl && (
                                        <a
                                            href={activeAttributionUrl}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            className="inline-flex shrink-0 items-center gap-1 font-medium text-[#2750B4] hover:underline"
                                        >
                                            Sumber Foto
                                            <ExternalLink className="h-3 w-3" />
                                        </a>
                                    )}
                                </figcaption>
                            )}
                        </figure>

                        <div className="mt-8">
                            <h2 className="text-lg font-bold text-[#1B2434] sm:text-xl">
                                Tentang Usaha
                            </h2>

                            {descriptionParagraphs.length > 0 ? (
                                <div className="mt-4 space-y-4 text-sm leading-relaxed text-slate-700 sm:text-base">
                                    {descriptionParagraphs.map(
                                        (paragraph, index) => (
                                            <p key={index}>{paragraph}</p>
                                        ),
                                    )}
                                </div>
                            ) : umkm.short_description ? (
                                <p className="mt-4 text-sm leading-relaxed text-slate-700 sm:text-base">
                                    {umkm.short_description}
                                </p>
                            ) : (
                                <p className="mt-4 text-sm leading-relaxed text-slate-500">
                                    Profil usaha ini telah terverifikasi
                                    berlokasi di wilayah Desa Pepe, Kecamatan
                                    Sedati, Kabupaten Sidoarjo.
                                </p>
                            )}
                        </div>

                        <div className="mt-8 border-t border-slate-200 pt-6">
                            <Link
                                href={umkmIndex()}
                                className="inline-flex items-center gap-2 rounded-md border border-slate-300 bg-white px-5 py-2.5 text-xs font-semibold text-[#1B2434] transition-colors hover:border-[#2750B4] hover:text-[#2750B4]"
                            >
                                <ArrowLeft className="h-4 w-4" />
                                Kembali ke Katalog UMKM
                            </Link>
                        </div>
                    </div>

                    {/* Sidebar Lokasi & Kontak Publik */}
                    <aside className="lg:col-span-4">
                        <div className="rounded-xl border border-slate-200 bg-[#F7F8FA] p-6 lg:sticky lg:top-24">
                            <h3 className="border-b border-slate-200 pb-3 text-base font-bold text-[#1B2434]">
                                Informasi Usaha &amp; Kontak
                            </h3>

                            <div className="mt-5 space-y-5">
                                <div className="flex items-start gap-3">
                                    <Tag className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                                    <div>
                                        <p className="text-[11px] font-semibold text-slate-500 uppercase">
                                            Kategori Usaha
                                        </p>
                                        <p className="mt-0.5 text-xs font-medium text-[#1B2434]">
                                            {umkm.category}
                                        </p>
                                    </div>
                                </div>

                                <div className="flex items-start gap-3">
                                    <MapPin className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                                    <div>
                                        <p className="text-[11px] font-semibold text-slate-500 uppercase">
                                            Lokasi / Alamat
                                        </p>
                                        <p className="mt-0.5 text-xs leading-relaxed text-slate-700">
                                            {umkm.address ??
                                                'Wilayah Desa Pepe, Kecamatan Sedati, Kabupaten Sidoarjo'}
                                        </p>
                                        {safeMapsUrl && (
                                            <a
                                                href={safeMapsUrl}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                className="mt-2 inline-flex items-center gap-1.5 rounded-md border border-[#2750B4]/30 bg-white px-3 py-1.5 text-[11px] font-semibold text-[#2750B4] transition-colors hover:bg-[#EAF0FF]"
                                            >
                                                <span>
                                                    Lihat di Google Maps
                                                </span>
                                                <ExternalLink className="h-3 w-3" />
                                            </a>
                                        )}
                                    </div>
                                </div>

                                <div className="flex items-start gap-3">
                                    <Phone className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                                    <div>
                                        <p className="text-[11px] font-semibold text-slate-500 uppercase">
                                            Kontak Resmi
                                        </p>
                                        {umkm.is_contact_public &&
                                        umkm.public_contact ? (
                                            <p className="mt-0.5 text-xs font-semibold text-[#1B2434]">
                                                {umkm.public_contact}
                                            </p>
                                        ) : (
                                            <p className="mt-0.5 text-xs leading-relaxed text-slate-500">
                                                Kontak pelaku usaha tidak
                                                ditampilkan secara publik atas
                                                pertimbangan privasi pemilik.
                                            </p>
                                        )}
                                    </div>
                                </div>

                                {safeSocialUrl && (
                                    <div className="flex items-start gap-3">
                                        <Globe className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                                        <div>
                                            <p className="text-[11px] font-semibold text-slate-500 uppercase">
                                                Tautan Usaha / Media Sosial
                                            </p>
                                            <a
                                                href={safeSocialUrl}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                className="mt-1 inline-flex items-center gap-1.5 text-xs font-semibold break-all text-[#2750B4] hover:underline"
                                            >
                                                <span>
                                                    Kunjungi Tautan Resmi
                                                </span>
                                                <ExternalLink className="h-3 w-3 shrink-0" />
                                            </a>
                                        </div>
                                    </div>
                                )}
                            </div>
                        </div>
                    </aside>
                </div>
            </PublicSection>

            {/* Rekomendasi UMKM Terkait */}
            {relatedUmkms.length > 0 && (
                <PublicSection tone="offWhite" bordered={false}>
                    <div className="flex flex-col justify-between gap-3 border-b border-slate-200 pb-5 sm:flex-row sm:items-end">
                        <div>
                            <p className="text-xs font-semibold tracking-[0.16em] text-[#2750B4] uppercase">
                                Jelajahi Lainnya
                            </p>
                            <h2 className="mt-1.5 text-xl font-bold tracking-tight text-[#1B2434] sm:text-2xl">
                                UMKM Terkait di Desa Pepe
                            </h2>
                        </div>
                        <Link
                            href={umkmIndex()}
                            className="inline-flex items-center gap-1 text-xs font-semibold text-[#2750B4] hover:text-[#1B2434]"
                        >
                            Lihat Semua UMKM
                            <ArrowRight className="h-3.5 w-3.5" />
                        </Link>
                    </div>

                    <div className="mt-8 grid grid-cols-1 gap-6 md:grid-cols-3">
                        {relatedUmkms.map((item) => (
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
                                    <div className="p-5">
                                        <span className="inline-block rounded-md bg-[#EAF0FF] px-2.5 py-0.5 text-[11px] font-semibold text-[#2750B4]">
                                            {item.category}
                                        </span>
                                        <h3 className="mt-3 text-base leading-snug font-bold text-[#1B2434] transition-colors group-hover:text-[#2750B4]">
                                            <Link href={umkmShow(item.slug)}>
                                                {item.name}
                                            </Link>
                                        </h3>
                                        {item.short_description && (
                                            <p className="mt-1.5 line-clamp-2 text-xs leading-relaxed text-slate-600">
                                                {item.short_description}
                                            </p>
                                        )}
                                    </div>
                                </div>

                                <div className="border-t border-slate-100 px-5 py-3.5">
                                    <Link
                                        href={umkmShow(item.slug)}
                                        className="inline-flex items-center gap-1 text-xs font-semibold text-[#2750B4] hover:text-[#1B2434]"
                                    >
                                        Lihat Profil
                                        <ArrowRight className="h-3.5 w-3.5" />
                                    </Link>
                                </div>
                            </article>
                        ))}
                    </div>
                </PublicSection>
            )}
        </>
    );
}
