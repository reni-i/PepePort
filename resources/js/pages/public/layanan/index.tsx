import { Head, Link } from '@inertiajs/react';
import {
    ArrowRight,
    Building2,
    CheckCircle2,
    ChevronDown,
    ExternalLink,
    FileText,
    Layers,
    RotateCcw,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import {
    EmptyState,
    PlaceholderNotice,
    SearchBar,
    SubpageHeader,
} from '@/components/public';
import { PublicSection } from '@/layouts/public-layout';
import { home } from '@/routes';
import { show as layananShow } from '@/routes/layanan';
import type { PublicServiceSummary } from '@/types';

interface LayananIndexProps {
    services: PublicServiceSummary[];
    categories: string[];
    plavonUrl?: string;
}

type ChannelFilter = 'semua' | 'kantor_desa' | 'plavon';

const DEFAULT_PLAVON_URL = 'https://plavon.sidoarjokab.go.id/';

export default function LayananIndex({
    services,
    categories,
    plavonUrl = DEFAULT_PLAVON_URL,
}: LayananIndexProps) {
    const [searchQuery, setSearchQuery] = useState('');
    const [activeCategory, setActiveCategory] = useState('Semua');
    const [activeChannel, setActiveChannel] = useState<ChannelFilter>('semua');

    const isFiltering =
        searchQuery.trim() !== '' ||
        activeCategory !== 'Semua' ||
        activeChannel !== 'semua';

    const filteredServices = useMemo(() => {
        const query = searchQuery.trim().toLowerCase();

        return services.filter((service) => {
            const matchesChannel =
                activeChannel === 'semua' ||
                service.service_channel === activeChannel;
            const matchesCategory =
                activeCategory === 'Semua' ||
                service.category === activeCategory;
            const matchesQuery =
                query === '' ||
                service.title.toLowerCase().includes(query) ||
                service.short_description.toLowerCase().includes(query) ||
                service.category.toLowerCase().includes(query);

            return matchesChannel && matchesCategory && matchesQuery;
        });
    }, [activeCategory, activeChannel, searchQuery, services]);

    const kantorDesaServices = useMemo(
        () =>
            filteredServices.filter(
                (item) => item.service_channel === 'kantor_desa',
            ),
        [filteredServices],
    );

    const plavonServices = useMemo(
        () =>
            filteredServices.filter(
                (item) => item.service_channel === 'plavon',
            ),
        [filteredServices],
    );

    const handleReset = () => {
        setSearchQuery('');
        setActiveCategory('Semua');
        setActiveChannel('semua');
    };

    const renderServiceRow = (service: PublicServiceSummary) => (
        <article
            key={service.id}
            className="group grid grid-cols-1 gap-4 p-5 transition-colors hover:bg-[#F7F8FA]/80 sm:p-6 lg:grid-cols-12 lg:items-center lg:gap-6"
        >
            <div className="flex flex-wrap items-center gap-2 lg:col-span-3">
                <span className="text-xs font-bold tracking-wider text-slate-400">
                    {service.code}
                </span>
                <span className="rounded-md bg-[#EAF0FF] px-2.5 py-1 text-[11px] font-semibold text-[#2750B4]">
                    {service.category}
                </span>
            </div>

            <div className="lg:col-span-6">
                <h4 className="text-base font-bold text-[#1B2434] transition-colors group-hover:text-[#2750B4] sm:text-lg">
                    <Link href={layananShow(service.slug)}>
                        {service.title}
                    </Link>
                </h4>
                <p className="mt-1.5 text-xs leading-relaxed text-slate-600 sm:text-sm">
                    {service.short_description}
                </p>
                <div className="mt-2.5 flex flex-wrap items-center gap-x-5 gap-y-1 text-[11px] text-slate-500">
                    {service.sub_services_count > 0 ? (
                        <span className="flex items-center gap-1.5 font-medium text-[#2750B4]">
                            <Layers className="h-3.5 w-3.5" />
                            {service.sub_services_count} sub-layanan / kondisi
                        </span>
                    ) : (
                        <span className="flex items-center gap-1.5">
                            <FileText className="h-3.5 w-3.5 text-[#2750B4]" />
                            {service.requirements_count} persyaratan
                        </span>
                    )}
                    <span className="inline-flex items-center gap-1 text-slate-600">
                        {service.service_channel === 'plavon'
                            ? 'Kanal: PLAVON Sidoarjo'
                            : 'Kanal: Kantor Desa Pepe'}
                    </span>
                </div>
            </div>

            <div className="flex items-center justify-start lg:col-span-3 lg:justify-end">
                <Link
                    href={layananShow(service.slug)}
                    className="inline-flex items-center gap-1.5 rounded-md border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-[#1B2434] transition-colors hover:border-[#2750B4] hover:text-[#2750B4]"
                >
                    Lihat Persyaratan
                    <ArrowRight className="h-3.5 w-3.5" />
                </Link>
            </div>
        </article>
    );

    return (
        <>
            <Head title="Layanan Desa Pepe" />

            {/* Header */}
            <SubpageHeader
                breadcrumbs={[
                    { label: 'Beranda', href: home() },
                    { label: 'Layanan' },
                ]}
                variant="service"
                label="KATALOG INFORMASI PELAYANAN"
                title="Layanan Administrasi & Kependudukan"
                description="Panduan persyaratan dan jalur pengurusan resmi Desa Pepe. PepePort hanya menyediakan informasi; layanan desa diurus langsung di Kantor Desa Pepe dan layanan Adminduk diajukan mandiri melalui PLAVON Sidoarjo."
            >
                {services.length > 0 ? (
                    <span className="inline-flex items-center gap-1.5 rounded-md border border-[#2750B4]/20 bg-white/95 px-3 py-1.5 text-[11px] font-semibold text-[#2750B4] shadow-xs">
                        <CheckCircle2 className="h-3.5 w-3.5 shrink-0" />
                        <span>{services.length} Layanan Terverifikasi</span>
                    </span>
                ) : (
                    <PlaceholderNotice
                        variant="badge"
                        message="Menunggu Verifikasi Resmi Layanan"
                    />
                )}
            </SubpageHeader>

            {/* Pencarian, Filter Dropdown Jalur & Kategori, dan 2 Kelompok Layanan */}
            <PublicSection tone="white">
                <div className="border-b border-slate-200 pb-6">
                    <div className="max-w-3xl">
                        <h2 className="text-xl font-bold tracking-tight text-[#0F1D3D] sm:text-2xl">
                            {isFiltering
                                ? 'Hasil Pencarian Layanan'
                                : 'Daftar Kelompok Layanan Resmi'}
                        </h2>
                        <p className="mt-1 text-xs text-slate-500 sm:text-sm">
                            Pilih layanan untuk membaca daftar berkas
                            persyaratan, sub-layanan, serta ketentuan khususnya.
                        </p>
                    </div>

                    {/* Toolbar Filter Minimalis: Search Bar + 2 Dropdown */}
                    <div className="mt-6 space-y-4">
                        <SearchBar
                            value={searchQuery}
                            onChange={setSearchQuery}
                            placeholder="Cari nama layanan atau keperluan surat..."
                            ariaLabel="Cari layanan desa"
                        />

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-12 lg:items-end">
                            {/* Dropdown 1: Jalur Pengurusan */}
                            <div className="lg:col-span-4">
                                <label
                                    htmlFor="filter-channel"
                                    className="mb-1.5 block text-xs font-semibold text-[#0F1D3D]"
                                >
                                    Jalur Pengurusan
                                </label>
                                <div className="relative">
                                    <select
                                        id="filter-channel"
                                        value={activeChannel}
                                        onChange={(event) =>
                                            setActiveChannel(
                                                event.target
                                                    .value as ChannelFilter,
                                            )
                                        }
                                        className="h-10.5 w-full appearance-none rounded-lg border border-slate-200 bg-white pr-9 pl-3.5 text-sm text-[#0F1D3D] transition-colors focus:border-[#2750B4] focus:ring-2 focus:ring-[#2750B4]/15 focus:outline-none"
                                    >
                                        <option value="semua">
                                            Semua Jalur
                                        </option>
                                        <option value="kantor_desa">
                                            Administrasi Desa (Kantor Desa)
                                        </option>
                                        <option value="plavon">
                                            Adminduk (PLAVON Sidoarjo)
                                        </option>
                                    </select>
                                    <ChevronDown
                                        aria-hidden="true"
                                        className="pointer-events-none absolute top-1/2 right-3 h-4 w-4 -translate-y-1/2 text-slate-400"
                                    />
                                </div>
                            </div>

                            {/* Dropdown 2: Kategori Layanan */}
                            <div className="lg:col-span-4">
                                <label
                                    htmlFor="filter-category"
                                    className="mb-1.5 block text-xs font-semibold text-[#0F1D3D]"
                                >
                                    Kategori Layanan
                                </label>
                                <div className="relative">
                                    <select
                                        id="filter-category"
                                        value={activeCategory}
                                        onChange={(event) =>
                                            setActiveCategory(
                                                event.target.value,
                                            )
                                        }
                                        className="h-10.5 w-full appearance-none rounded-lg border border-slate-200 bg-white pr-9 pl-3.5 text-sm text-[#0F1D3D] transition-colors focus:border-[#2750B4] focus:ring-2 focus:ring-[#2750B4]/15 focus:outline-none"
                                    >
                                        <option value="Semua">
                                            Semua Kategori
                                        </option>
                                        {categories.map((category) => (
                                            <option
                                                key={category}
                                                value={category}
                                            >
                                                {category}
                                            </option>
                                        ))}
                                    </select>
                                    <ChevronDown
                                        aria-hidden="true"
                                        className="pointer-events-none absolute top-1/2 right-3 h-4 w-4 -translate-y-1/2 text-slate-400"
                                    />
                                </div>
                            </div>

                            {/* Ringkasan Jumlah Hasil & Reset Filter */}
                            <div className="flex flex-wrap items-center justify-between gap-3 sm:col-span-2 lg:col-span-4 lg:justify-end lg:pb-2">
                                <p
                                    aria-live="polite"
                                    className="text-xs font-medium text-slate-500"
                                >
                                    Menampilkan{' '}
                                    <span className="font-semibold text-[#0F1D3D]">
                                        {filteredServices.length}
                                    </span>{' '}
                                    dari {services.length} layanan
                                </p>

                                {isFiltering && (
                                    <button
                                        type="button"
                                        onClick={handleReset}
                                        className="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-[#2750B4] transition-colors hover:border-[#2750B4]/40 hover:bg-[#EAF0FF]/50"
                                    >
                                        <RotateCcw className="h-3.5 w-3.5" />
                                        <span>Reset Filter</span>
                                    </button>
                                )}
                            </div>
                        </div>
                    </div>
                </div>

                {/* Daftar 2 Kelompok Layanan atau Empty State */}
                {services.length === 0 ? (
                    <div className="mt-10">
                        <EmptyState
                            title="Belum ada layanan resmi yang dipublikasikan"
                            description="Daftar 16 kelompok layanan administrasi desa dan kependudukan telah disiapkan di sistem dan akan ditampilkan setelah diverifikasi resmi oleh Pemerintah Desa Pepe."
                        />
                    </div>
                ) : filteredServices.length === 0 ? (
                    <div className="mt-10">
                        <EmptyState
                            title="Layanan tidak ditemukan"
                            description="Tidak ada layanan resmi yang sesuai dengan kata kunci, jalur, atau kategori yang Anda pilih."
                            actionLabel="Reset Pencarian & Filter"
                            onAction={handleReset}
                        />
                    </div>
                ) : (
                    <div className="mt-10 space-y-12">
                        {/* Kelompok A: Layanan Administrasi Desa */}
                        {kantorDesaServices.length > 0 && (
                            <section aria-labelledby="kelompok-administrasi-desa">
                                <div className="flex flex-col justify-between gap-3 border-b border-slate-200 pb-4 sm:flex-row sm:items-end">
                                    <div>
                                        <span className="inline-flex items-center gap-1.5 text-xs font-semibold tracking-[0.14em] text-[#2750B4] uppercase">
                                            <Building2 className="h-3.5 w-3.5" />
                                            Kelompok A • Kantor Desa Pepe
                                        </span>
                                        <h3
                                            id="kelompok-administrasi-desa"
                                            className="mt-1 text-lg font-bold text-[#1B2434] sm:text-xl"
                                        >
                                            Layanan Administrasi Desa (
                                            {kantorDesaServices.length})
                                        </h3>
                                        <p className="mt-1 text-xs leading-relaxed text-slate-600 sm:text-sm">
                                            Warga membaca informasi dan
                                            persyaratan di PepePort, lalu datang
                                            langsung ke Kantor Desa Pepe untuk
                                            mengurus layanan.
                                        </p>
                                    </div>
                                </div>

                                <div className="mt-5 divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white">
                                    {kantorDesaServices.map(renderServiceRow)}
                                </div>
                            </section>
                        )}

                        {/* Kelompok B: Layanan Administrasi Kependudukan (PLAVON) */}
                        {plavonServices.length > 0 && (
                            <section aria-labelledby="kelompok-adminduk-plavon">
                                <div className="flex flex-col justify-between gap-4 rounded-t-xl border border-b-0 border-[#2750B4]/20 bg-[#EAF0FF]/50 p-5 sm:flex-row sm:items-center sm:p-6">
                                    <div>
                                        <span className="inline-flex items-center gap-1.5 text-xs font-semibold tracking-[0.14em] text-[#2750B4] uppercase">
                                            <ExternalLink className="h-3.5 w-3.5" />
                                            Kelompok B • PLAVON Sidoarjo
                                        </span>
                                        <h3
                                            id="kelompok-adminduk-plavon"
                                            className="mt-1 text-lg font-bold text-[#0F1D3D] sm:text-xl"
                                        >
                                            Layanan Administrasi Kependudukan (
                                            {plavonServices.length})
                                        </h3>
                                        <p className="mt-1 max-w-2xl text-xs leading-relaxed text-slate-700 sm:text-sm">
                                            Pengajuan dilakukan secara mandiri
                                            melalui portal resmi PLAVON
                                            Disdukcapil Sidoarjo. Seluruh
                                            dokumen wajib difoto dari dokumen
                                            asli, bukan fotokopi.
                                        </p>
                                    </div>

                                    <a
                                        href={plavonUrl}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="inline-flex shrink-0 items-center justify-center gap-2 rounded-md bg-[#2750B4] px-4 py-2.5 text-xs font-semibold text-white transition-colors hover:bg-[#1E3F91]"
                                    >
                                        <span>Buka PLAVON Sidoarjo</span>
                                        <ExternalLink className="h-3.5 w-3.5" />
                                    </a>
                                </div>

                                <div className="divide-y divide-slate-200 rounded-b-xl border border-slate-200 bg-white">
                                    {plavonServices.map(renderServiceRow)}
                                </div>
                            </section>
                        )}
                    </div>
                )}
            </PublicSection>

            {/* Panduan Jalur Pelayanan Resmi */}
            <PublicSection tone="offWhite" bordered={false}>
                <div className="border-b border-slate-200 pb-6">
                    <p className="text-xs font-semibold tracking-[0.16em] text-[#2750B4] uppercase">
                        Panduan Resmi Pelayanan
                    </p>
                    <h2 className="mt-2 text-2xl font-bold tracking-tight text-[#1B2434] sm:text-3xl">
                        Alur Pengurusan Sesuai Jalur Layanan
                    </h2>
                    <p className="mt-2 max-w-3xl text-xs leading-relaxed text-slate-600 sm:text-sm">
                        PepePort berfungsi sebagai pusat informasi persyaratan
                        dan tidak menerima formulir pengajuan maupun unggahan
                        dokumen kependudukan warga.
                    </p>
                </div>

                <div className="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <div className="rounded-xl border border-t-4 border-slate-200 border-t-[#0F1D3D] bg-white p-6 shadow-2xs">
                        <div className="flex items-center gap-2 text-xs font-bold tracking-wider text-[#0F1D3D] uppercase">
                            <Building2 className="h-4 w-4 text-[#2750B4]" />
                            Jalur A — Administrasi Desa (Kantor Desa Pepe)
                        </div>
                        <ol className="mt-4 space-y-3 text-xs leading-relaxed text-slate-700 sm:text-sm">
                            <li>
                                <span className="font-semibold text-[#1B2434]">
                                    1. Baca Persyaratan:
                                </span>{' '}
                                Buka detail layanan yang dibutuhkan pada
                                kelompok Layanan Administrasi Desa di PepePort.
                            </li>
                            <li>
                                <span className="font-semibold text-[#1B2434]">
                                    2. Lengkapi Berkas &amp; Ketentuan:
                                </span>{' '}
                                Siapkan pengantar RT/RW, fotokopi KK/KTP, serta
                                materai Rp10.000 apabila dipersyaratkan.
                            </li>
                            <li>
                                <span className="font-semibold text-[#1B2434]">
                                    3. Datang ke Kantor Desa Pepe:
                                </span>{' '}
                                Serahkan berkas secara langsung kepada petugas
                                pelayanan di Kantor Desa Pepe.
                            </li>
                        </ol>
                    </div>

                    <div className="rounded-xl border border-t-4 border-[#2750B4]/25 border-t-[#2750B4] bg-white p-6 shadow-2xs">
                        <div className="flex items-center gap-2 text-xs font-bold tracking-wider text-[#2750B4] uppercase">
                            <ExternalLink className="h-4 w-4" />
                            Jalur B — Adminduk (PLAVON Sidoarjo)
                        </div>
                        <ol className="mt-4 space-y-3 text-xs leading-relaxed text-slate-700 sm:text-sm">
                            <li>
                                <span className="font-semibold text-[#1B2434]">
                                    1. Buat Akun &amp; Login di PLAVON:
                                </span>{' '}
                                Kunjungi{' '}
                                <a
                                    href={plavonUrl}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="font-semibold text-[#2750B4] underline"
                                >
                                    plavon.sidoarjokab.go.id
                                </a>{' '}
                                untuk membuat akun atau masuk.
                            </li>
                            <li>
                                <span className="font-semibold text-[#1B2434]">
                                    2. Pilih Jenis Pengurusan &amp; Unggah Foto
                                    Asli:
                                </span>{' '}
                                Seluruh berkas harus difoto dari dokumen asli,
                                bukan fotokopi.
                            </li>
                            <li>
                                <span className="font-semibold text-[#1B2434]">
                                    3. Ketentuan Khusus Akta Kelahiran:
                                </span>{' '}
                                Jika anak belum masuk KK, warga harus datang ke
                                Balai Desa untuk mengisi formulir F1.01 terlebih
                                dahulu.
                            </li>
                        </ol>
                    </div>
                </div>
            </PublicSection>
        </>
    );
}
