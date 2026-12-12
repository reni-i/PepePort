import { Head, Link } from '@inertiajs/react';
import {
    ArrowRight,
    Building2,
    Calendar,
    CheckCircle2,
    Clock,
    Compass,
    ExternalLink,
    Globe,
    Landmark,
    Mail,
    MapPin,
    Phone,
    User,
    Users,
} from 'lucide-react';
import { PublicMediaImage, SubpageHeader } from '@/components/public';
import { PublicSection } from '@/layouts/public-layout';
import { home } from '@/routes';
import { index as layananIndex } from '@/routes/layanan';
import { index as pepebotIndex } from '@/routes/pepebot';
import type {
    PublicVillageOfficial,
    PublicVillagePotential,
    PublicVillageProfileProps,
} from '@/types';

interface ProfilDesaProps {
    villageProfile: PublicVillageProfileProps;
    officials: PublicVillageOfficial[];
    potentials: PublicVillagePotential[];
}

const OFFICIAL_WEBSITE_URL = 'https://pepe-sedati.desa.id/';
const HISTORICAL_EVENT_PHOTO_URL = '/images/profil/pepe-bersholawat-2023.jpg';
const HISTORICAL_EVENT_SOURCE_URL =
    'https://sidoarjokab.go.id/berita/detail/1692030566/0';
const GOOGLE_MAPS_EMBED_URL =
    'https://www.google.com/maps?q=Kantor+Desa+Pepe,+Jl.+H.+Soelaiman+No.+1,+Sedati,+Sidoarjo&output=embed';
const GOOGLE_MAPS_DIRECT_URL =
    'https://www.google.com/maps/search/?api=1&query=Kantor+Desa+Pepe,+Jl.+H.+Soelaiman+No.+1,+Sedati,+Sidoarjo';

function getOfficialCategoryLabel(category: string): string {
    switch (category) {
        case 'pimpinan':
            return 'Unsur Pimpinan';
        case 'sekretariat':
            return 'Unsur Sekretariat';
        default:
            return 'Perangkat Pelaksana';
    }
}

function isSafePortalLink(url: string | null | undefined): url is string {
    if (!url) {
        return false;
    }

    const trimmed = url.trim();

    if (trimmed === '' || trimmed.startsWith('//')) {
        return false;
    }

    return (
        trimmed.startsWith('/') ||
        trimmed.startsWith('https://') ||
        trimmed.startsWith('http://')
    );
}

function parseCoordinate(
    value: string | null,
    min: number,
    max: number,
): number | null {
    if (!value) {
        return null;
    }

    const parsed = Number(value);

    if (!Number.isFinite(parsed) || parsed < min || parsed > max) {
        return null;
    }

    return parsed;
}

export default function ProfilDesa({
    villageProfile,
    officials,
    potentials,
}: ProfilDesaProps) {
    const isVerified = villageProfile.is_verified;

    const parsedLat = isVerified
        ? parseCoordinate(villageProfile.map_latitude, -90, 90)
        : null;
    const parsedLon = isVerified
        ? parseCoordinate(villageProfile.map_longitude, -180, 180)
        : null;
    const hasCoordinates = parsedLat !== null && parsedLon !== null;

    const hasVerifiedHistory =
        isVerified && villageProfile.history_paragraphs.length > 0;
    const hasVerifiedVisionOrMission =
        isVerified &&
        Boolean(
            villageProfile.vision_text || villageProfile.missions.length > 0,
        );
    const hasVerifiedGeographyOrFacilities =
        isVerified &&
        Boolean(
            villageProfile.area_size ||
            villageProfile.population_summary ||
            villageProfile.territory_divisions ||
            villageProfile.public_facilities.length > 0 ||
            potentials.length > 0,
        );
    const hasVerifiedOfficials = isVerified && officials.length > 0;

    const activePotentials = potentials.filter((item) => !item.is_historical);
    const historicalPotentials = potentials.filter((item) =>
        Boolean(item.is_historical),
    );

    const identityRows = [
        { label: 'Nama Desa', value: villageProfile.village_name },
        isVerified && villageProfile.district_name
            ? { label: 'Kecamatan', value: villageProfile.district_name }
            : null,
        isVerified && villageProfile.regency_name
            ? { label: 'Kabupaten', value: villageProfile.regency_name }
            : null,
        isVerified && villageProfile.province_name
            ? { label: 'Provinsi', value: villageProfile.province_name }
            : null,
        isVerified && villageProfile.region_code
            ? { label: 'Kode Desa', value: villageProfile.region_code }
            : null,
        isVerified && villageProfile.postal_code
            ? { label: 'Kode Pos', value: villageProfile.postal_code }
            : null,
        isVerified && villageProfile.office_address
            ? {
                  label: 'Alamat Kantor',
                  value: villageProfile.office_address,
              }
            : null,
    ].filter((row): row is { label: string; value: string } => row !== null);

    return (
        <>
            <Head title={`Profil ${villageProfile.village_name}`} />

            {/* A. Subpage Header */}
            <SubpageHeader
                breadcrumbs={[
                    { label: 'Beranda', href: home() },
                    { label: 'Profil Desa' },
                ]}
                variant="government"
                label="PROFIL PEMERINTAH DESA"
                title={`Profil ${villageProfile.village_name}`}
                description="Identitas administratif, gambaran umum wilayah, dokumentasi kegiatan resmi, serta lokasi dan kontak Kantor Pemerintah Desa Pepe, Kecamatan Sedati, Kabupaten Sidoarjo."
            >
                {isVerified && (
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="inline-flex items-center gap-1.5 rounded-md border border-[#2750B4]/20 bg-white/95 px-3 py-1.5 text-[11px] font-semibold text-[#2750B4] shadow-xs">
                            <CheckCircle2 className="h-3.5 w-3.5 shrink-0" />
                            <span>Profil Resmi Terverifikasi</span>
                        </span>
                    </div>
                )}
            </SubpageHeader>

            {/* B. Identitas Desa */}
            <PublicSection tone="white">
                <div className="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:gap-12">
                    <div className="lg:col-span-4">
                        <p className="text-xs font-semibold tracking-[0.16em] text-[#2750B4] uppercase">
                            Identitas Desa
                        </p>
                        <h2 className="mt-2 text-2xl font-bold tracking-tight text-[#1B2434]">
                            Data Administratif {villageProfile.village_name}
                        </h2>
                        <p className="mt-3 text-xs leading-relaxed text-slate-600 sm:text-sm">
                            Data kedudukan administratif berdasarkan registrasi
                            wilayah Kemendagri dan portal resmi Pemerintah Desa
                            Pepe (
                            <a
                                href={OFFICIAL_WEBSITE_URL}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="font-semibold text-[#2750B4] hover:underline"
                            >
                                pepe-sedati.desa.id
                            </a>
                            ).
                        </p>
                    </div>

                    <div className="lg:col-span-8">
                        <dl className="divide-y divide-slate-200 border-y border-slate-200">
                            {identityRows.map((row) => (
                                <div
                                    key={row.label}
                                    className="grid grid-cols-1 gap-1 py-4 sm:grid-cols-12 sm:items-baseline sm:gap-6"
                                >
                                    <dt className="text-xs font-semibold text-slate-500 sm:col-span-4">
                                        {row.label}
                                    </dt>
                                    <dd className="text-sm leading-relaxed font-medium text-[#1B2434] sm:col-span-8">
                                        {row.value}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    </div>
                </div>
            </PublicSection>

            {/* C. Gambaran Umum Desa */}
            <PublicSection tone="offWhite">
                <div className="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:gap-12">
                    <div className="lg:col-span-4">
                        <p className="text-xs font-semibold tracking-[0.16em] text-[#2750B4] uppercase">
                            Gambaran Umum
                        </p>
                        <h2 className="mt-2 text-2xl font-bold tracking-tight text-[#1B2434]">
                            Sekilas {villageProfile.village_name}, Kecamatan
                            Sedati
                        </h2>
                    </div>

                    <div className="space-y-4 text-sm leading-relaxed text-slate-600 sm:text-base lg:col-span-8">
                        <p>
                            <strong className="font-semibold text-[#1B2434]">
                                Desa Pepe
                            </strong>{' '}
                            berada di wilayah administrasi Kecamatan Sedati,
                            Kabupaten Sidoarjo, Provinsi Jawa Timur dengan kode
                            desa{' '}
                            <span className="font-medium text-[#1B2434]">
                                3515172002
                            </span>{' '}
                            dan kode pos{' '}
                            <span className="font-medium text-[#1B2434]">
                                61253
                            </span>
                            . Kantor Pemerintah Desa Pepe berkedudukan di Jalan
                            H. Soelaiman No. 1, Desa Pepe.
                        </p>

                        <p>
                            Berdasarkan publikasi Pemerintah Kabupaten Sidoarjo
                            (
                            <a
                                href={HISTORICAL_EVENT_SOURCE_URL}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="font-semibold text-[#2750B4] hover:underline"
                            >
                                sidoarjokab.go.id
                            </a>
                            , 13 Agustus 2023), Desa Pepe memiliki letak wilayah
                            yang strategis karena berdekatan dengan kawasan
                            Bandara Juanda dan mencatat perkembangan pembangunan
                            desa yang aktif.
                        </p>

                        <p>
                            Melalui portal resmi{' '}
                            <a
                                href={OFFICIAL_WEBSITE_URL}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="font-semibold text-[#2750B4] hover:underline"
                            >
                                pepe-sedati.desa.id
                            </a>
                            , Pemerintah Desa Pepe mempublikasikan dokumen
                            Peraturan Desa APBDes Tahun Anggaran 2026 (Perdes
                            Nomor 5 Tahun 2025 terbit 14 Januari 2026 dan Perdes
                            Nomor 7 Tahun 2026 terbit 25 November 2026) serta
                            penguatan layanan keterbukaan informasi PPID (17
                            Juni 2026). Pada bidang administrasi kependudukan,
                            Disdukcapil Kabupaten Sidoarjo (
                            <a
                                href="https://disdukcapil.sidoarjokab.go.id/berita/jebete-sayang-desa-pepe-kecamatan-sedati"
                                target="_blank"
                                rel="noopener noreferrer"
                                className="font-semibold text-[#2750B4] hover:underline"
                            >
                                disdukcapil.sidoarjokab.go.id
                            </a>
                            , 29 Februari 2024) mencatat pelayanan jemput bola{' '}
                            <em>Jebete Sayang</em> di Desa Pepe berhasil
                            memproses 236 permohonan dokumen warga.
                        </p>
                    </div>
                </div>
            </PublicSection>

            {/* D. Dokumentasi Kegiatan (Foto Resmi Historis) */}
            <PublicSection tone="white">
                <div className="mb-8 max-w-2xl">
                    <p className="text-xs font-semibold tracking-[0.16em] text-[#2750B4] uppercase">
                        Dokumentasi Kegiatan
                    </p>
                    <h2 className="mt-2 text-2xl font-bold tracking-tight text-[#1B2434] sm:text-3xl">
                        Arsip Dokumentasi Kegiatan Desa Pepe
                    </h2>
                </div>

                <div className="grid grid-cols-1 items-center gap-8 lg:grid-cols-12 lg:gap-12">
                    <div className="lg:col-span-6">
                        <figure>
                            <div className="overflow-hidden rounded-xl border border-slate-200 bg-slate-100">
                                <PublicMediaImage
                                    src={HISTORICAL_EVENT_PHOTO_URL}
                                    alt="Pepe Bersholawat HUT RI dan Tasyakuran Desa di Balai Desa Pepe, Kecamatan Sedati pada 13 Agustus 2023"
                                    className="aspect-[16/10] w-full object-cover object-center"
                                    fallback={
                                        <div className="flex aspect-[16/10] w-full items-center justify-center bg-[#EAF0FF]/50 text-[#2750B4]">
                                            <Landmark className="h-9 w-9" />
                                        </div>
                                    }
                                />
                            </div>
                            <figcaption className="mt-2.5 text-xs text-slate-500">
                                Sumber foto: Pemerintah Kabupaten Sidoarjo (13
                                Agustus 2023).
                            </figcaption>
                        </figure>
                    </div>

                    <div className="lg:col-span-6">
                        <div className="flex flex-wrap items-center gap-2.5 text-xs">
                            <span className="inline-flex items-center gap-1.5 rounded-md border border-amber-200 bg-amber-50 px-2.5 py-1 font-semibold text-amber-800">
                                <Calendar className="h-3.5 w-3.5" />
                                <span>
                                    Dokumentasi Kegiatan Historis • 13 Agustus
                                    2023
                                </span>
                            </span>
                        </div>

                        <h3 className="mt-4 text-xl font-bold tracking-tight text-[#1B2434] sm:text-2xl">
                            Pepe Bersholawat di Kantor Desa Pepe
                        </h3>

                        <p className="mt-3 text-sm leading-relaxed text-slate-600 sm:text-base">
                            Kegiatan peringatan HUT Kemerdekaan RI dan
                            Tasyakuran Desa bertajuk{' '}
                            <em>&ldquo;Pepe Bersholawat&rdquo;</em> yang
                            berlangsung di Kantor Desa Pepe, Kecamatan Sedati
                            pada 13 Agustus 2023 dan dihadiri Wakil Bupati
                            Sidoarjo bersama masyarakat setempat.
                        </p>

                        <p className="mt-3 text-xs leading-relaxed text-slate-500 sm:text-sm">
                            Foto ini disajikan sebagai arsip dokumentasi
                            kegiatan historis masyarakat tahun 2023 dan bukan
                            merupakan gambaran kondisi fisik desa saat ini.
                        </p>

                        <div className="mt-6 border-t border-slate-200 pt-4 text-xs text-slate-600">
                            <span>Sumber resmi: </span>
                            <a
                                href={HISTORICAL_EVENT_SOURCE_URL}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex items-center gap-1 font-semibold text-[#2750B4] hover:underline"
                            >
                                <span>
                                    Pemerintah Kabupaten Sidoarjo
                                    (sidoarjokab.go.id)
                                </span>
                                <ExternalLink className="h-3 w-3" />
                            </a>
                        </div>
                    </div>
                </div>

                {isVerified && villageProfile.hero_image_url && (
                    <div className="mt-10 border-t border-slate-200 pt-8">
                        <figure className="max-w-3xl">
                            <div className="overflow-hidden rounded-xl border border-slate-200 bg-slate-100">
                                <PublicMediaImage
                                    src={villageProfile.hero_image_url}
                                    alt={
                                        villageProfile.hero_image_caption ??
                                        `Dokumentasi resmi ${villageProfile.village_name}`
                                    }
                                    className="aspect-[16/9] w-full object-cover"
                                    fallback={
                                        <div className="flex aspect-[16/9] w-full items-center justify-center bg-[#EAF0FF]/50 text-[#2750B4]">
                                            <Landmark className="h-8 w-8" />
                                        </div>
                                    }
                                />
                            </div>
                            {villageProfile.hero_image_caption && (
                                <figcaption className="mt-2.5 text-xs text-slate-500">
                                    {villageProfile.hero_image_caption}
                                </figcaption>
                            )}
                        </figure>
                    </div>
                )}
            </PublicSection>

            {/* E. Sejarah, Visi & Misi, Kondisi Geografis, Pemerintahan (Hanya tampil jika data terverifikasi tersedia) */}
            {hasVerifiedHistory && (
                <PublicSection tone="offWhite">
                    <div className="grid grid-cols-1 items-start gap-10 lg:grid-cols-12 lg:gap-12">
                        {villageProfile.history_image_url && (
                            <div className="lg:col-span-5">
                                <figure>
                                    <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
                                        <PublicMediaImage
                                            src={
                                                villageProfile.history_image_url
                                            }
                                            alt={
                                                villageProfile.history_title ??
                                                `Arsip sejarah ${villageProfile.village_name}`
                                            }
                                            className="aspect-[4/3] w-full object-cover"
                                            fallback={
                                                <div className="flex aspect-[4/3] w-full items-center justify-center bg-[#EAF0FF]/60 text-[#2750B4]">
                                                    <Landmark className="h-8 w-8" />
                                                </div>
                                            }
                                        />
                                    </div>
                                    <figcaption className="mt-2.5 text-xs text-slate-500">
                                        Dokumentasi arsip sejarah resmi{' '}
                                        {villageProfile.village_name}.
                                    </figcaption>
                                </figure>
                            </div>
                        )}

                        <div
                            className={
                                villageProfile.history_image_url
                                    ? 'lg:col-span-7'
                                    : 'lg:col-span-12'
                            }
                        >
                            <p className="text-xs font-semibold tracking-[0.16em] text-[#2750B4] uppercase">
                                Sejarah Desa
                            </p>
                            <h2 className="mt-2 text-2xl font-bold tracking-tight text-[#1B2434] sm:text-3xl">
                                {villageProfile.history_title ??
                                    `Sejarah ${villageProfile.village_name}`}
                            </h2>
                            <div className="mt-5 space-y-4 text-sm leading-relaxed text-slate-600 sm:text-base">
                                {villageProfile.history_paragraphs.map(
                                    (paragraph, index) => (
                                        <p key={index}>{paragraph}</p>
                                    ),
                                )}
                            </div>
                        </div>
                    </div>
                </PublicSection>
            )}

            {hasVerifiedVisionOrMission && (
                <PublicSection tone="white">
                    <div className="max-w-3xl">
                        <p className="text-xs font-semibold tracking-[0.16em] text-[#2750B4] uppercase">
                            Visi &amp; Misi Resmi
                        </p>
                        <h2 className="mt-2 text-2xl font-bold tracking-tight text-[#1B2434] sm:text-3xl">
                            Arah Pembangunan {villageProfile.village_name}
                        </h2>
                    </div>

                    <div className="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-12">
                        {villageProfile.vision_text && (
                            <div className="rounded-xl border border-[#2750B4]/20 bg-[#EAF0FF]/45 p-6 lg:col-span-5">
                                <p className="text-xs font-semibold tracking-wider text-[#2750B4] uppercase">
                                    Visi Desa
                                </p>
                                <blockquote className="mt-3 text-base leading-relaxed font-semibold text-[#1B2434] sm:text-lg">
                                    &ldquo;{villageProfile.vision_text}&rdquo;
                                </blockquote>
                            </div>
                        )}

                        {villageProfile.missions.length > 0 && (
                            <div
                                className={`divide-y divide-slate-200 border-y border-slate-200 ${
                                    villageProfile.vision_text
                                        ? 'lg:col-span-7'
                                        : 'lg:col-span-12'
                                }`}
                            >
                                {villageProfile.missions.map((mission) => (
                                    <div
                                        key={mission.code}
                                        className="flex items-start gap-4 py-4"
                                    >
                                        <span className="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-[#EAF0FF] text-xs font-bold text-[#2750B4]">
                                            {mission.code}
                                        </span>
                                        <div>
                                            <h3 className="text-sm font-bold text-[#1B2434]">
                                                {mission.title}
                                            </h3>
                                            {mission.description && (
                                                <p className="mt-1 text-xs leading-relaxed text-slate-600 sm:text-sm">
                                                    {mission.description}
                                                </p>
                                            )}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </div>
                </PublicSection>
            )}

            {hasVerifiedGeographyOrFacilities && (
                <PublicSection tone="offWhite">
                    <div className="max-w-3xl">
                        <p className="text-xs font-semibold tracking-[0.16em] text-[#2750B4] uppercase">
                            Kondisi Geografis &amp; Potensi
                        </p>
                        <h2 className="mt-2 text-2xl font-bold tracking-tight text-[#1B2434] sm:text-3xl">
                            Wilayah &amp; Fasilitas{' '}
                            {villageProfile.village_name}
                        </h2>
                    </div>

                    {(villageProfile.area_size ||
                        villageProfile.population_summary ||
                        villageProfile.territory_divisions) && (
                        <dl className="mt-8 grid grid-cols-1 divide-y divide-slate-200 border-y border-slate-200 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                            {villageProfile.area_size && (
                                <div className="py-4 sm:px-6 sm:first:pl-0">
                                    <dt className="flex items-center gap-2 text-xs font-semibold text-slate-500">
                                        <Compass className="h-4 w-4 text-[#2750B4]" />
                                        <span>Luas Wilayah</span>
                                    </dt>
                                    <dd className="mt-1.5 text-xl font-bold text-[#1B2434]">
                                        {villageProfile.area_size}
                                    </dd>
                                </div>
                            )}

                            {villageProfile.population_summary && (
                                <div className="py-4 sm:px-6 sm:first:pl-0">
                                    <dt className="flex items-center gap-2 text-xs font-semibold text-slate-500">
                                        <Users className="h-4 w-4 text-[#2750B4]" />
                                        <span>Jumlah Penduduk</span>
                                    </dt>
                                    <dd className="mt-1.5 text-xl font-bold text-[#1B2434]">
                                        {villageProfile.population_summary}
                                    </dd>
                                </div>
                            )}

                            {villageProfile.territory_divisions && (
                                <div className="py-4 sm:px-6 sm:first:pl-0">
                                    <dt className="flex items-center gap-2 text-xs font-semibold text-slate-500">
                                        <Landmark className="h-4 w-4 text-[#2750B4]" />
                                        <span>Pembagian Wilayah</span>
                                    </dt>
                                    <dd className="mt-1.5 text-xl font-bold text-[#1B2434]">
                                        {villageProfile.territory_divisions}
                                    </dd>
                                </div>
                            )}
                        </dl>
                    )}

                    {villageProfile.public_facilities.length > 0 && (
                        <div className="mt-8 rounded-xl border border-slate-200 bg-white p-6">
                            <div className="flex items-center gap-2 border-b border-slate-200 pb-3">
                                <Building2 className="h-4 w-4 text-[#2750B4]" />
                                <h3 className="text-base font-bold text-[#1B2434]">
                                    Fasilitas Umum Terverifikasi
                                </h3>
                            </div>
                            <ul className="mt-4 divide-y divide-slate-200">
                                {villageProfile.public_facilities.map(
                                    (facility, index) => (
                                        <li
                                            key={`${facility.name}-${index}`}
                                            className="flex flex-col justify-between gap-1 py-3 sm:flex-row sm:items-center"
                                        >
                                            <span className="text-sm font-semibold text-[#1B2434]">
                                                {facility.name}
                                            </span>
                                            <span className="text-xs text-slate-600">
                                                {facility.status}
                                            </span>
                                        </li>
                                    ),
                                )}
                            </ul>
                        </div>
                    )}

                    {(activePotentials.length > 0 ||
                        historicalPotentials.length > 0) && (
                        <div className="mt-8 divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white">
                            {[...activePotentials, ...historicalPotentials].map(
                                (item) => (
                                    <article
                                        key={item.id}
                                        className="p-5 sm:p-6"
                                    >
                                        <div className="flex flex-wrap items-center gap-2 text-[11px]">
                                            <span className="rounded-md bg-[#EAF0FF] px-2.5 py-0.5 font-semibold text-[#2750B4]">
                                                {item.tag}
                                            </span>
                                            <span className="rounded-md bg-slate-100 px-2.5 py-0.5 font-medium text-slate-600">
                                                {item.activity_status_label}
                                                {item.data_year
                                                    ? ` • ${item.data_year}`
                                                    : ''}
                                            </span>
                                        </div>
                                        <h3 className="mt-2.5 text-base font-bold text-[#1B2434]">
                                            {item.title}
                                        </h3>
                                        <p className="mt-1.5 text-xs leading-relaxed text-slate-600 sm:text-sm">
                                            {item.description}
                                        </p>
                                        {item.source_name && (
                                            <p className="mt-2.5 text-[11px] text-slate-500">
                                                Sumber:{' '}
                                                {isSafePortalLink(
                                                    item.source_url,
                                                ) ? (
                                                    <a
                                                        href={item.source_url}
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        className="font-semibold text-[#2750B4] hover:underline"
                                                    >
                                                        {item.source_name}
                                                    </a>
                                                ) : (
                                                    item.source_name
                                                )}
                                            </p>
                                        )}
                                    </article>
                                ),
                            )}
                        </div>
                    )}
                </PublicSection>
            )}

            {hasVerifiedOfficials && (
                <PublicSection tone="white">
                    <div className="max-w-3xl">
                        <p className="text-xs font-semibold tracking-[0.16em] text-[#2750B4] uppercase">
                            Pemerintahan Desa
                        </p>
                        <h2 className="mt-2 text-2xl font-bold tracking-tight text-[#1B2434] sm:text-3xl">
                            Struktur Perangkat {villageProfile.village_name}
                        </h2>
                    </div>

                    <div className="mt-8 divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white">
                        {officials.map((official) => (
                            <article
                                key={official.id}
                                className="flex items-start gap-4 p-5 sm:items-center sm:p-6"
                            >
                                <div className="h-14 w-14 shrink-0 overflow-hidden rounded-lg border border-slate-200 bg-[#EAF0FF]/60">
                                    <PublicMediaImage
                                        src={official.photo_url}
                                        alt={
                                            official.name ?? official.role_title
                                        }
                                        className="h-full w-full object-cover"
                                        fallback={
                                            <div className="flex h-full w-full items-center justify-center text-[#2750B4]">
                                                <User className="h-6 w-6" />
                                            </div>
                                        }
                                    />
                                </div>
                                <div>
                                    <span className="text-[11px] font-semibold text-[#2750B4] uppercase">
                                        {getOfficialCategoryLabel(
                                            official.category,
                                        )}
                                    </span>
                                    <h3 className="mt-0.5 text-sm font-bold text-[#1B2434] sm:text-base">
                                        {official.name ?? official.role_title}
                                    </h3>
                                    <p className="text-xs font-medium text-slate-600">
                                        {official.role_title}
                                    </p>
                                    {official.scope && (
                                        <p className="mt-1 text-xs leading-relaxed text-slate-500">
                                            {official.scope}
                                        </p>
                                    )}
                                </div>
                            </article>
                        ))}
                    </div>
                </PublicSection>
            )}

            {/* F. Lokasi dan Kontak */}
            <PublicSection tone="offWhite" bordered={false}>
                <div className="mb-8 max-w-2xl">
                    <p className="text-xs font-semibold tracking-[0.16em] text-[#2750B4] uppercase">
                        Lokasi &amp; Kontak Resmi
                    </p>
                    <h2 className="mt-2 text-2xl font-bold tracking-tight text-[#1B2434] sm:text-3xl">
                        Kantor Pemerintah {villageProfile.village_name}
                    </h2>
                    <p className="mt-2 text-xs leading-relaxed text-slate-600 sm:text-sm">
                        Alamat kantor desa, koordinat lokasi resmi, dan saluran
                        komunikasi Pemerintah Desa Pepe, Kecamatan Sedati,
                        Kabupaten Sidoarjo.
                    </p>
                </div>

                <div className="grid grid-cols-1 items-stretch gap-8 lg:grid-cols-12">
                    {/* Peta Google Maps Kantor Desa */}
                    <div className="flex flex-col justify-between overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs lg:col-span-7">
                        <div className="h-[320px] min-h-[320px] w-full bg-slate-100 sm:h-[380px] sm:min-h-[380px] lg:h-full lg:min-h-[420px] lg:flex-1">
                            <iframe
                                title="Lokasi Kantor Desa Pepe di Google Maps"
                                src={GOOGLE_MAPS_EMBED_URL}
                                width="100%"
                                height="100%"
                                style={{ border: 0 }}
                                loading="lazy"
                                allowFullScreen
                                referrerPolicy="no-referrer-when-downgrade"
                                className="h-full w-full"
                            />
                        </div>

                        <div className="flex flex-col justify-between gap-2 border-t border-slate-200 bg-white px-6 py-4 text-xs text-slate-500 sm:flex-row sm:items-center">
                            <div className="min-w-0">
                                <p className="font-semibold text-[#1B2434]">
                                    Kantor {villageProfile.village_name},
                                    Kecamatan Sedati
                                </p>
                                <p className="mt-0.5 text-slate-500">
                                    {hasCoordinates
                                        ? `Koordinat Resmi: ${parsedLat}, ${parsedLon}`
                                        : 'Jl. H. Soelaiman No. 1, Desa Pepe, Kec. Sedati, Kab. Sidoarjo 61253'}
                                </p>
                            </div>
                            <a
                                href={GOOGLE_MAPS_DIRECT_URL}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex shrink-0 items-center gap-1.5 font-semibold text-[#2750B4] hover:underline"
                            >
                                <span>Buka di Google Maps</span>
                                <ExternalLink className="h-3.5 w-3.5" />
                            </a>
                        </div>
                    </div>

                    {/* Informasi Kontak Resmi */}
                    <div className="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-6 sm:p-8 lg:col-span-5">
                        <div>
                            <h3 className="text-lg font-bold text-[#1B2434]">
                                Kontak &amp; Kanal Resmi
                            </h3>
                            <p className="mt-1 text-xs leading-relaxed text-slate-500">
                                Pemerintah {villageProfile.village_name},
                                Kabupaten Sidoarjo.
                            </p>

                            <dl className="mt-5 divide-y divide-slate-200 border-t border-slate-200">
                                {isVerified &&
                                    villageProfile.office_address && (
                                        <div className="flex items-start gap-3 py-3.5">
                                            <MapPin className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                                            <div>
                                                <dt className="text-xs font-semibold text-[#1B2434]">
                                                    Alamat Kantor
                                                </dt>
                                                <dd className="mt-0.5 text-xs leading-relaxed text-slate-600">
                                                    {
                                                        villageProfile.office_address
                                                    }
                                                </dd>
                                            </div>
                                        </div>
                                    )}

                                {isVerified &&
                                    villageProfile.official_phone && (
                                        <div className="flex items-start gap-3 py-3.5">
                                            <Phone className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                                            <div>
                                                <dt className="text-xs font-semibold text-[#1B2434]">
                                                    Nomor Telepon
                                                </dt>
                                                <dd className="mt-0.5 text-xs text-slate-600">
                                                    <a
                                                        href={`tel:${villageProfile.official_phone}`}
                                                        className="font-medium text-[#1B2434] hover:text-[#2750B4] hover:underline"
                                                    >
                                                        {
                                                            villageProfile.official_phone
                                                        }
                                                    </a>
                                                </dd>
                                            </div>
                                        </div>
                                    )}

                                {isVerified &&
                                    villageProfile.official_email && (
                                        <div className="flex items-start gap-3 py-3.5">
                                            <Mail className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                                            <div>
                                                <dt className="text-xs font-semibold text-[#1B2434]">
                                                    Email Resmi
                                                </dt>
                                                <dd className="mt-0.5 text-xs text-slate-600">
                                                    <a
                                                        href={`mailto:${villageProfile.official_email}`}
                                                        className="font-medium text-[#1B2434] hover:text-[#2750B4] hover:underline"
                                                    >
                                                        {
                                                            villageProfile.official_email
                                                        }
                                                    </a>
                                                </dd>
                                            </div>
                                        </div>
                                    )}

                                {isVerified && villageProfile.service_hours && (
                                    <div className="flex items-start gap-3 py-3.5">
                                        <Clock className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                                        <div>
                                            <dt className="text-xs font-semibold text-[#1B2434]">
                                                Jam Pelayanan Kantor
                                            </dt>
                                            <dd className="mt-0.5 text-xs text-slate-600">
                                                {villageProfile.service_hours}
                                            </dd>
                                        </div>
                                    </div>
                                )}

                                <div className="flex items-start gap-3 py-3.5">
                                    <Globe className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                                    <div className="space-y-1">
                                        <dt className="text-xs font-semibold text-[#1B2434]">
                                            Website &amp; Instagram Resmi
                                        </dt>
                                        <dd className="flex flex-col gap-1 text-xs">
                                            <a
                                                href={OFFICIAL_WEBSITE_URL}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                className="inline-flex items-center gap-1 font-semibold text-[#2750B4] hover:underline"
                                            >
                                                <span>pepe-sedati.desa.id</span>
                                                <ExternalLink className="h-3 w-3" />
                                            </a>
                                            {isVerified &&
                                                isSafePortalLink(
                                                    villageProfile.official_instagram,
                                                ) && (
                                                    <a
                                                        href={
                                                            villageProfile.official_instagram
                                                        }
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        className="inline-flex items-center gap-1 font-semibold text-[#2750B4] hover:underline"
                                                    >
                                                        <span>
                                                            @pemdes_pepe
                                                        </span>
                                                        <ExternalLink className="h-3 w-3" />
                                                    </a>
                                                )}
                                        </dd>
                                    </div>
                                </div>
                            </dl>
                        </div>

                        <div className="mt-6 flex flex-wrap items-center gap-3 border-t border-slate-200 pt-5">
                            <Link
                                href={layananIndex()}
                                className="inline-flex items-center gap-1.5 rounded-md bg-[#2750B4] px-4 py-2.5 text-xs font-semibold text-white transition-colors hover:bg-[#1E3F91]"
                            >
                                <span>Lihat Layanan Desa</span>
                                <ArrowRight className="h-3.5 w-3.5" />
                            </Link>
                            <Link
                                href={pepebotIndex()}
                                className="inline-flex items-center rounded-md border border-slate-300 px-4 py-2.5 text-xs font-semibold text-[#1B2434] transition-colors hover:border-[#2750B4] hover:text-[#2750B4]"
                            >
                                Tanya PepeBot
                            </Link>
                        </div>
                    </div>
                </div>
            </PublicSection>
        </>
    );
}
