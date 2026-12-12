import { Head, Link } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    ArrowRight,
    Building2,
    CheckCircle2,
    Clock,
    Coins,
    ExternalLink,
    FileText,
    Info,
    Layers,
} from 'lucide-react';
import { useState } from 'react';
import {
    PlaceholderNotice,
    ServiceChannelGuide,
    SubpageHeader,
} from '@/components/public';
import { PublicSection } from '@/layouts/public-layout';
import { home } from '@/routes';
import { index as layananIndex, show as layananShow } from '@/routes/layanan';
import type {
    PublicRelatedService,
    PublicServiceDetail,
    ServiceRequirementType,
    StructuredRequirementItem,
} from '@/types';

interface LayananShowProps {
    service: PublicServiceDetail;
    relatedServices: PublicRelatedService[];
}

function getRequirementBadge(type: ServiceRequirementType): {
    label: string;
    className: string;
} {
    switch (type) {
        case 'opsional':
            return {
                label: 'Opsional',
                className: 'border-sky-200 bg-sky-50 text-sky-800',
            };
        case 'bersyarat':
            return {
                label: 'Bersyarat',
                className: 'border-amber-200 bg-amber-50 text-amber-800',
            };
        default:
            return {
                label: 'Wajib',
                className: 'border-[#2750B4]/20 bg-[#EAF0FF] text-[#2750B4]',
            };
    }
}

function RequirementList({ items }: { items: StructuredRequirementItem[] }) {
    if (items.length === 0) {
        return (
            <p className="mt-4 text-sm text-slate-500 italic">
                Belum ada daftar persyaratan khusus yang tercantum.
            </p>
        );
    }

    return (
        <ul className="mt-5 space-y-3">
            {items.map((req, index) => {
                const badge = getRequirementBadge(req.requirement_type);

                return (
                    <li
                        key={index}
                        className="rounded-lg border border-slate-200 bg-[#F7F8FA] p-4"
                    >
                        <div className="flex flex-wrap items-start justify-between gap-2">
                            <div className="flex items-start gap-3">
                                <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                                <span className="text-sm leading-relaxed font-medium text-[#1B2434]">
                                    {req.label}
                                </span>
                            </div>
                            <span
                                className={`inline-flex shrink-0 items-center rounded-md border px-2 py-0.5 text-[10px] font-semibold uppercase ${badge.className}`}
                            >
                                {badge.label}
                            </span>
                        </div>

                        {req.condition_note && (
                            <p className="mt-2 pl-7 text-xs leading-relaxed text-slate-600">
                                Ketentuan: {req.condition_note}
                            </p>
                        )}
                    </li>
                );
            })}
        </ul>
    );
}

export default function LayananShow({
    service,
    relatedServices,
}: LayananShowProps) {
    const hasSubServices = service.sub_services.length > 0;
    const [activeSubSlug, setActiveSubSlug] = useState<string>(
        service.sub_services[0]?.slug ?? '',
    );

    const activeSubService =
        service.sub_services.find((item) => item.slug === activeSubSlug) ??
        service.sub_services[0] ??
        null;

    const isPlavon = service.service_channel === 'plavon';
    const displayedProcedures =
        activeSubService && activeSubService.procedures.length > 0
            ? activeSubService.procedures
            : service.procedures;

    return (
        <>
            <Head title={service.title} />

            {/* Header Detail Layanan */}
            <SubpageHeader
                breadcrumbs={[
                    { label: 'Beranda', href: home() },
                    { label: 'Layanan', href: layananIndex() },
                    { label: service.title },
                ]}
                variant="service"
                label={service.category}
                title={service.title}
                description={service.short_description}
            >
                <div className="flex flex-wrap items-center gap-2">
                    <span className="inline-flex items-center gap-1.5 rounded-md border border-[#2750B4]/20 bg-white/95 px-3 py-1.5 text-[11px] font-semibold text-[#2750B4] shadow-xs">
                        {isPlavon ? (
                            <ExternalLink className="h-3.5 w-3.5 shrink-0" />
                        ) : (
                            <Building2 className="h-3.5 w-3.5 shrink-0" />
                        )}
                        <span>
                            {isPlavon
                                ? 'Kanal: PLAVON Sidoarjo'
                                : 'Kanal: Kantor Desa Pepe'}
                        </span>
                    </span>
                    <span className="inline-flex items-center gap-1.5 rounded-md border border-emerald-200 bg-white/95 px-3 py-1.5 text-[11px] font-semibold text-emerald-700 shadow-xs">
                        <CheckCircle2 className="h-3.5 w-3.5 shrink-0" />
                        <span>Layanan Terverifikasi Resmi</span>
                    </span>
                </div>
            </SubpageHeader>

            {/* Konten Detail Layanan */}
            <PublicSection tone="white" bordered={relatedServices.length > 0}>
                <div className="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:gap-12">
                    {/* Kolom Kiri: Deskripsi, Sub-layanan, Persyaratan, Ketentuan Khusus, Prosedur */}
                    <div className="lg:col-span-8">
                        <div>
                            <h2 className="text-lg font-bold text-[#1B2434] sm:text-xl">
                                Gambaran Umum Layanan
                            </h2>
                            <div className="mt-4 space-y-4 text-sm leading-relaxed text-slate-700 sm:text-base">
                                {service.paragraphs.map((paragraph, idx) => (
                                    <p key={idx}>{paragraph}</p>
                                ))}
                            </div>
                        </div>

                        {/* Sub-Layanan / Kondisi Bertingkat */}
                        {hasSubServices && activeSubService && (
                            <div className="mt-10 border-t border-slate-200 pt-8">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <h2 className="flex items-center gap-2 text-lg font-bold text-[#1B2434] sm:text-xl">
                                        <Layers className="h-5 w-5 text-[#2750B4]" />
                                        <span>
                                            Pilih Sub-Layanan / Kondisi (
                                            {service.sub_services.length})
                                        </span>
                                    </h2>
                                </div>

                                <div
                                    className="mt-4 flex flex-wrap gap-2"
                                    role="tablist"
                                    aria-label="Daftar sub-layanan"
                                >
                                    {service.sub_services.map((sub) => {
                                        const isSelected =
                                            sub.slug === activeSubService.slug;
                                        return (
                                            <button
                                                key={sub.id}
                                                type="button"
                                                role="tab"
                                                aria-selected={isSelected}
                                                onClick={() =>
                                                    setActiveSubSlug(sub.slug)
                                                }
                                                className={`rounded-lg border px-3.5 py-2 text-xs font-semibold transition-colors ${
                                                    isSelected
                                                        ? 'border-[#2750B4] bg-[#2750B4] text-white'
                                                        : 'border-slate-200 bg-[#F7F8FA] text-[#1B2434] hover:border-[#2750B4]/50 hover:text-[#2750B4]'
                                                }`}
                                            >
                                                {sub.title}
                                            </button>
                                        );
                                    })}
                                </div>

                                <div className="mt-6 rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <h3 className="text-base font-bold text-[#1B2434] sm:text-lg">
                                            Persyaratan:{' '}
                                            {activeSubService.title}
                                        </h3>
                                        <span className="text-[11px] font-medium text-slate-500">
                                            {
                                                activeSubService.requirements
                                                    .length
                                            }{' '}
                                            item
                                        </span>
                                    </div>

                                    {activeSubService.summary && (
                                        <p className="mt-2 text-xs leading-relaxed text-slate-600 sm:text-sm">
                                            {activeSubService.summary}
                                        </p>
                                    )}

                                    {activeSubService.action_note && (
                                        <div className="mt-4 flex items-start gap-2.5 rounded-lg border border-amber-300 bg-amber-50 p-4 text-xs leading-relaxed text-amber-950 sm:text-sm">
                                            <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0 text-amber-700" />
                                            <span className="font-semibold">
                                                {activeSubService.action_note}
                                            </span>
                                        </div>
                                    )}

                                    <RequirementList
                                        items={activeSubService.requirements}
                                    />
                                </div>
                            </div>
                        )}

                        {/* Persyaratan Dokumen Layanan (untuk layanan tanpa sub-layanan) */}
                        {!hasSubServices && (
                            <div className="mt-10 border-t border-slate-200 pt-8">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <h2 className="text-lg font-bold text-[#1B2434] sm:text-xl">
                                        Persyaratan Dokumen &amp; Ketentuan
                                    </h2>
                                    <span className="text-[11px] font-medium text-slate-500">
                                        {service.requirement_items.length} item
                                    </span>
                                </div>

                                <RequirementList
                                    items={service.requirement_items}
                                />
                            </div>
                        )}

                        {/* Ketentuan Khusus / Catatan Wajib */}
                        {service.special_notes.length > 0 && (
                            <div className="mt-8 rounded-xl border border-amber-200 bg-amber-50/70 p-5">
                                <div className="flex items-start gap-2.5">
                                    <Info className="mt-0.5 h-4 w-4 shrink-0 text-amber-700" />
                                    <div className="space-y-2">
                                        <h2 className="text-sm font-bold text-amber-950">
                                            Ketentuan Khusus &amp; Catatan
                                            Penting
                                        </h2>
                                        <ul className="list-disc space-y-1.5 pl-4 text-xs leading-relaxed text-amber-950 sm:text-sm">
                                            {service.special_notes.map(
                                                (note, index) => (
                                                    <li key={index}>{note}</li>
                                                ),
                                            )}
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        )}

                        {/* Tahapan atau Prosedur Pengurusan */}
                        <div className="mt-10 border-t border-slate-200 pt-8">
                            <h2 className="text-lg font-bold text-[#1B2434] sm:text-xl">
                                Tahapan &amp; Alur Pengurusan
                            </h2>

                            {displayedProcedures.length > 0 ? (
                                <ol className="mt-5 divide-y divide-slate-200 border-y border-slate-200">
                                    {displayedProcedures.map((step, index) => (
                                        <li
                                            key={index}
                                            className="flex items-start gap-4 py-4"
                                        >
                                            <span className="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-[#EAF0FF] text-xs font-bold text-[#2750B4]">
                                                {String(index + 1).padStart(
                                                    2,
                                                    '0',
                                                )}
                                            </span>
                                            <span className="pt-0.5 text-sm leading-relaxed text-slate-700">
                                                {step}
                                            </span>
                                        </li>
                                    ))}
                                </ol>
                            ) : (
                                <p className="mt-4 text-sm text-slate-500 italic">
                                    Belum ada rincian langkah prosedur yang
                                    tercantum.
                                </p>
                            )}
                        </div>

                        {/* Informasi Tambahan */}
                        {service.additional_info && (
                            <PlaceholderNotice
                                variant="inline"
                                title="Informasi Tambahan"
                                message={service.additional_info}
                                className="mt-8"
                            />
                        )}

                        <div className="mt-8 border-t border-slate-200 pt-6">
                            <Link
                                href={layananIndex()}
                                className="inline-flex items-center gap-2 rounded-md border border-slate-300 bg-white px-5 py-2.5 text-xs font-semibold text-[#1B2434] transition-colors hover:border-[#2750B4] hover:text-[#2750B4]"
                            >
                                <ArrowLeft className="h-4 w-4" />
                                Kembali ke Daftar Layanan
                            </Link>
                        </div>
                    </div>

                    {/* Kolom Kanan: Ringkasan Kanal & Panduan Pengurusan */}
                    <aside className="lg:col-span-4">
                        <div className="rounded-xl border border-slate-200 bg-[#F7F8FA] p-6 lg:sticky lg:top-24">
                            <h3 className="border-b border-slate-200 pb-3 text-base font-bold text-[#1B2434]">
                                Ringkasan Layanan
                            </h3>

                            <div className="mt-5 space-y-5">
                                <div className="flex items-start gap-3">
                                    <FileText className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                                    <div>
                                        <p className="text-[11px] font-semibold text-slate-500 uppercase">
                                            Kategori
                                        </p>
                                        <p className="mt-0.5 text-sm font-semibold text-[#1B2434]">
                                            {service.category}
                                        </p>
                                    </div>
                                </div>

                                <div className="flex items-start gap-3">
                                    {isPlavon ? (
                                        <ExternalLink className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                                    ) : (
                                        <Building2 className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                                    )}
                                    <div>
                                        <p className="text-[11px] font-semibold text-slate-500 uppercase">
                                            Kanal Pengurusan
                                        </p>
                                        <p className="mt-0.5 text-xs leading-relaxed font-semibold text-[#1B2434]">
                                            {isPlavon
                                                ? 'PLAVON Disdukcapil Sidoarjo'
                                                : 'Kantor Desa Pepe'}
                                        </p>
                                    </div>
                                </div>

                                <div className="flex items-start gap-3">
                                    <Clock className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                                    <div>
                                        <p className="text-[11px] font-semibold text-slate-500 uppercase">
                                            Estimasi Waktu
                                        </p>
                                        <p
                                            className={`mt-0.5 text-xs leading-relaxed ${
                                                service.estimated_duration
                                                    ? 'text-slate-700'
                                                    : 'text-slate-500 italic'
                                            }`}
                                        >
                                            {service.estimated_duration ??
                                                'Belum tercantum (konfirmasi langsung ke Kantor Desa / PLAVON).'}
                                        </p>
                                    </div>
                                </div>

                                <div className="flex items-start gap-3">
                                    <Coins className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                                    <div>
                                        <p className="text-[11px] font-semibold text-slate-500 uppercase">
                                            Informasi Biaya
                                        </p>
                                        <p
                                            className={`mt-0.5 text-xs leading-relaxed ${
                                                service.fee_information
                                                    ? 'text-slate-700'
                                                    : 'text-slate-500 italic'
                                            }`}
                                        >
                                            {service.fee_information ??
                                                'Belum tercantum (konfirmasi langsung ke Kantor Desa / PLAVON).'}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <ServiceChannelGuide
                                serviceChannel={service.service_channel}
                                externalUrl={service.external_url}
                            />
                        </div>
                    </aside>
                </div>
            </PublicSection>

            {/* Rekomendasi Layanan Lainnya */}
            {relatedServices.length > 0 && (
                <PublicSection tone="offWhite" bordered={false}>
                    <div className="flex flex-col justify-between gap-3 border-b border-slate-200 pb-5 sm:flex-row sm:items-end">
                        <div>
                            <p className="text-xs font-semibold tracking-[0.16em] text-[#2750B4] uppercase">
                                Layanan Terkait
                            </p>
                            <h2 className="mt-1.5 text-xl font-bold tracking-tight text-[#1B2434] sm:text-2xl">
                                Layanan Lainnya
                            </h2>
                        </div>
                        <Link
                            href={layananIndex()}
                            className="inline-flex items-center gap-1 text-xs font-semibold text-[#2750B4] hover:text-[#1B2434]"
                        >
                            Lihat Semua Layanan
                            <ArrowRight className="h-3.5 w-3.5" />
                        </Link>
                    </div>

                    <div className="mt-8 grid grid-cols-1 gap-6 md:grid-cols-3">
                        {relatedServices.map((item) => (
                            <article
                                key={item.id}
                                className="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-6 shadow-xs transition-shadow hover:shadow-md"
                            >
                                <div>
                                    <span className="inline-block rounded-md bg-[#EAF0FF] px-2.5 py-0.5 text-[11px] font-semibold text-[#2750B4]">
                                        {item.category}
                                    </span>
                                    <h3 className="mt-3 text-base leading-snug font-bold text-[#1B2434]">
                                        <Link
                                            href={layananShow(item.slug)}
                                            className="transition-colors hover:text-[#2750B4]"
                                        >
                                            {item.title}
                                        </Link>
                                    </h3>
                                    <p className="mt-2 line-clamp-2 text-xs leading-relaxed text-slate-600">
                                        {item.short_description}
                                    </p>
                                </div>

                                <div className="mt-5 border-t border-slate-100 pt-3.5">
                                    <Link
                                        href={layananShow(item.slug)}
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
            )}
        </>
    );
}
