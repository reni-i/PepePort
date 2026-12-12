import { Head, Link, setLayoutProps } from '@inertiajs/react';
import {
    ArrowLeft,
    CheckCircle2,
    ClipboardList,
    Clock,
    ShieldCheck,
    Star,
} from 'lucide-react';
import { ServiceForm } from '@/components/admin/service-form';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    edit as servicesEdit,
    index as servicesIndex,
    update as servicesUpdate,
} from '@/routes/admin/services';

interface AuditUser {
    id: number;
    name: string;
}

interface EditableService {
    id: number;
    title: string;
    slug: string;
    category: string;
    service_channel: string;
    short_description: string;
    description: string;
    requirements: string[];
    procedures: string[];
    estimated_duration: string | null;
    fee_information: string | null;
    additional_info: string | null;
    special_notes?: string[];
    external_url?: string | null;
    is_featured: boolean;
    sort_order: number;
    is_verified: boolean;
    is_active: boolean;
    verified_at: string | null;
    created_at: string | null;
    updated_at: string | null;
    creator: AuditUser | null;
    updater: AuditUser | null;
    verifier: AuditUser | null;
}

interface ServicesEditProps {
    service: EditableService;
    categories: string[];
}

function formatAuditDate(isoDate: string | null): string {
    if (!isoDate) {
        return 'Belum tersedia';
    }

    const parsed = new Date(isoDate);

    if (Number.isNaN(parsed.getTime())) {
        return 'Belum tersedia';
    }

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(parsed);
}

export default function ServicesEdit({
    service,
    categories,
}: ServicesEditProps) {
    setLayoutProps({
        breadcrumbs: [
            {
                title: 'Dashboard Admin',
                href: adminDashboard(),
            },
            {
                title: 'Layanan Desa',
                href: servicesIndex(),
            },
            {
                title: 'Edit Layanan',
                href: servicesEdit(service.id),
            },
        ],
    });

    return (
        <>
            <Head title={`Edit Layanan: ${service.title}`} />

            <div className="space-y-6">
                <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div className="space-y-1.5">
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="inline-flex items-center gap-1.5 rounded-full bg-[#EAF0FF] px-3 py-1 text-[11px] font-semibold text-[#2750B4]">
                                    <ClipboardList className="h-3.5 w-3.5" />
                                    Edit Layanan Desa
                                </span>
                                {service.is_verified ? (
                                    <Badge className="border-emerald-200 bg-emerald-50 text-emerald-700">
                                        <CheckCircle2 className="h-3 w-3" />
                                        Terverifikasi Resmi
                                    </Badge>
                                ) : (
                                    <Badge className="border-amber-200 bg-amber-50 text-amber-700">
                                        <Clock className="h-3 w-3" />
                                        Belum Terverifikasi
                                    </Badge>
                                )}
                                <Badge
                                    className={
                                        service.is_active
                                            ? 'border-[#2750B4]/20 bg-[#EAF0FF] text-[#2750B4]'
                                            : 'border-slate-200 bg-slate-100 text-slate-600'
                                    }
                                >
                                    {service.is_active ? 'Aktif' : 'Nonaktif'}
                                </Badge>
                                {service.is_featured && (
                                    <Badge className="border-indigo-200 bg-indigo-50 text-indigo-700">
                                        <Star className="h-3 w-3" />
                                        Unggulan
                                    </Badge>
                                )}
                            </div>
                            <h1 className="text-xl font-semibold tracking-tight text-[#1B2434] sm:text-2xl">
                                {service.title}
                            </h1>
                            <p className="max-w-2xl text-sm text-slate-600">
                                Perbarui rincian layanan desa. Perubahan status
                                verifikasi resmi hanya dapat dilakukan melalui
                                aksi verifikasi pada halaman daftar.
                            </p>
                        </div>

                        <Button
                            asChild
                            variant="outline"
                            size="sm"
                            className="shrink-0 border-slate-200 bg-white text-xs font-medium text-[#1B2434]"
                        >
                            <Link href={servicesIndex()} prefetch>
                                <ArrowLeft className="h-3.5 w-3.5" />
                                Kembali ke Daftar
                            </Link>
                        </Button>
                    </div>
                </section>

                <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                    <div className="mb-3 flex items-center gap-2 text-xs font-semibold text-[#1B2434]">
                        <ShieldCheck className="h-4 w-4 text-[#2750B4]" />
                        <span>Informasi Audit &amp; Status</span>
                    </div>
                    <dl className="grid gap-3 text-xs sm:grid-cols-2 lg:grid-cols-4">
                        <div className="rounded-lg bg-[#F7F8FA] px-3.5 py-2.5">
                            <dt className="text-slate-500">Pembuat</dt>
                            <dd className="mt-0.5 font-medium text-[#1B2434]">
                                {service.creator?.name ?? 'Sistem / Seeder'}
                            </dd>
                        </div>
                        <div className="rounded-lg bg-[#F7F8FA] px-3.5 py-2.5">
                            <dt className="text-slate-500">
                                Pengubah Terakhir
                            </dt>
                            <dd className="mt-0.5 font-medium text-[#1B2434]">
                                {service.updater?.name ?? 'Belum tercatat'}
                            </dd>
                        </div>
                        <div className="rounded-lg bg-[#F7F8FA] px-3.5 py-2.5">
                            <dt className="text-slate-500">Verifikator</dt>
                            <dd className="mt-0.5 font-medium text-[#1B2434]">
                                {service.verifier
                                    ? `${service.verifier.name} (${formatAuditDate(service.verified_at)})`
                                    : 'Belum diverifikasi'}
                            </dd>
                        </div>
                        <div className="rounded-lg bg-[#F7F8FA] px-3.5 py-2.5">
                            <dt className="text-slate-500">
                                Diperbarui Terakhir
                            </dt>
                            <dd className="mt-0.5 font-medium text-[#1B2434]">
                                {formatAuditDate(service.updated_at)}
                            </dd>
                        </div>
                    </dl>
                </section>

                <ServiceForm
                    mode="edit"
                    categories={categories}
                    initialValues={{
                        title: service.title,
                        slug: service.slug,
                        category: service.category,
                        service_channel: service.service_channel,
                        short_description: service.short_description,
                        description: service.description,
                        requirements: service.requirements ?? [],
                        procedures: service.procedures ?? [],
                        estimated_duration: service.estimated_duration ?? '',
                        fee_information: service.fee_information ?? '',
                        additional_info: service.additional_info ?? '',
                        external_url: service.external_url ?? '',
                        is_featured: service.is_featured,
                        sort_order: String(service.sort_order),
                        is_active: service.is_active,
                    }}
                    submitRoute={servicesUpdate(service.id)}
                    cancelHref={servicesIndex()}
                />
            </div>
        </>
    );
}
