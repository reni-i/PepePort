import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { ArrowLeft, Store } from 'lucide-react';
import { UmkmForm } from '@/components/admin/umkm-form';
import {
    formatUmkmDateTime,
    UmkmActiveBadge,
    UmkmVerificationBadge,
    type UmkmDetailItem,
    type UmkmOption,
} from '@/components/admin/umkm-status-badge';
import { Button } from '@/components/ui/button';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    edit as umkmEdit,
    index as umkmIndex,
    show as umkmShow,
    update as umkmUpdate,
} from '@/routes/admin/umkm';

interface AdminUmkmEditProps {
    umkm: UmkmDetailItem;
    categories: string[];
    discoverySources: UmkmOption[];
    verificationStatuses: UmkmOption[];
}

export default function AdminUmkmEdit({
    umkm,
    categories,
    discoverySources,
    verificationStatuses,
}: AdminUmkmEditProps) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Dashboard Admin', href: adminDashboard() },
            { title: 'Kelola UMKM', href: umkmIndex() },
            { title: umkm.name, href: umkmShow(umkm.id) },
            { title: 'Edit', href: umkmEdit(umkm.id) },
        ],
    });

    return (
        <>
            <Head title={`Edit UMKM — ${umkm.name}`} />

            <div className="space-y-6">
                <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div className="space-y-1.5">
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="inline-flex items-center gap-1.5 rounded-full bg-[#EAF0FF] px-3 py-1 text-[11px] font-semibold text-[#2750B4]">
                                    <Store className="h-3.5 w-3.5" />
                                    Edit Data UMKM
                                </span>
                                <UmkmVerificationBadge
                                    status={umkm.verification_status}
                                    label={umkm.verification_label}
                                />
                                <UmkmActiveBadge
                                    isActive={umkm.is_active}
                                    deletedAt={umkm.deleted_at}
                                />
                            </div>
                            <h1 className="text-xl font-semibold tracking-tight text-[#1B2434] sm:text-2xl">
                                {umkm.name}
                            </h1>
                            <p className="text-xs text-slate-500">
                                Diperbarui:{' '}
                                {formatUmkmDateTime(umkm.updated_at)}
                                {umkm.updater
                                    ? ` oleh ${umkm.updater.name}`
                                    : ''}
                                {umkm.verifier
                                    ? ` • Diverifikasi oleh ${umkm.verifier.name}`
                                    : ''}
                            </p>
                        </div>

                        <Button
                            asChild
                            variant="outline"
                            size="sm"
                            className="shrink-0 border-slate-200 bg-white text-xs font-medium text-[#1B2434]"
                        >
                            <Link href={umkmShow(umkm.id)}>
                                <ArrowLeft className="h-3.5 w-3.5" />
                                Kembali ke Detail
                            </Link>
                        </Button>
                    </div>
                </section>

                <UmkmForm
                    mode="edit"
                    categories={categories}
                    discoverySources={discoverySources}
                    verificationStatuses={verificationStatuses}
                    existingImageUrl={umkm.image_url}
                    initialValues={{
                        name: umkm.name,
                        slug: umkm.slug,
                        category: umkm.category,
                        short_description: umkm.short_description ?? '',
                        description: umkm.description ?? '',
                        address: umkm.address ?? '',
                        google_maps_url: umkm.google_maps_url ?? '',
                        village_area_verified: umkm.village_area_verified,
                        image_attribution: umkm.image_attribution ?? '',
                        image_source_url: umkm.image_source_url ?? '',
                        is_image_illustration: umkm.is_image_illustration,
                        source_contact: umkm.source_contact ?? '',
                        public_contact: umkm.public_contact ?? '',
                        social_url: umkm.social_url ?? '',
                        is_contact_public: umkm.is_contact_public,
                        discovery_source: umkm.discovery_source,
                        source_url: umkm.source_url ?? '',
                        source_checked_at: umkm.source_checked_at ?? '',
                        confirmation_note: umkm.confirmation_note ?? '',
                        verification_status: umkm.verification_status,
                        is_active: umkm.is_active,
                        is_featured: umkm.is_featured,
                        sort_order: String(umkm.sort_order),
                    }}
                    submitRoute={umkmUpdate(umkm.id)}
                    cancelHref={umkmShow(umkm.id)}
                />
            </div>
        </>
    );
}
