import { Head, Link, setLayoutProps } from '@inertiajs/react';
import {
    ArrowLeft,
    CalendarDays,
    CheckCircle2,
    Clock,
    ExternalLink,
} from 'lucide-react';
import { ActivityForm } from '@/components/admin/activity-form';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    edit as activitiesEdit,
    index as activitiesIndex,
    update as activitiesUpdate,
} from '@/routes/admin/activities';
import { show as kegiatanShow } from '@/routes/kegiatan';

interface AuditUser {
    id: number;
    name: string;
}

interface EditableActivityItem {
    id: number;
    title: string;
    slug: string;
    category: string;
    summary: string;
    description: string;
    activity_date: string;
    date_label: string | null;
    start_time: string | null;
    end_time: string | null;
    time_label: string | null;
    location: string;
    organizer: string | null;
    image_url: string | null;
    image_attribution: string | null;
    image_source_url: string | null;
    source_name: string | null;
    source_url: string | null;
    publication_status: 'draft' | 'published';
    is_featured: boolean;
    created_at: string | null;
    updated_at: string | null;
    creator: AuditUser | null;
    updater: AuditUser | null;
}

interface AdminActivityEditProps {
    activityItem: EditableActivityItem;
    categories: string[];
}

export default function AdminActivityEdit({
    activityItem,
    categories,
}: AdminActivityEditProps) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Dashboard Admin', href: adminDashboard() },
            { title: 'Kegiatan Desa', href: activitiesIndex() },
            { title: 'Edit Kegiatan', href: activitiesEdit(activityItem.id) },
        ],
    });

    return (
        <>
            <Head title={`Edit Kegiatan: ${activityItem.title}`} />

            <div className="space-y-6">
                <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div className="space-y-1.5">
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="inline-flex items-center gap-1.5 rounded-full bg-[#EAF0FF] px-3 py-1 text-[11px] font-semibold text-[#2750B4]">
                                    <CalendarDays className="h-3.5 w-3.5" />
                                    Edit Kegiatan
                                </span>
                                {activityItem.publication_status ===
                                'published' ? (
                                    <Badge className="border-emerald-200 bg-emerald-50 text-emerald-700">
                                        <CheckCircle2 className="h-3 w-3" />
                                        Dipublikasikan
                                    </Badge>
                                ) : (
                                    <Badge className="border-amber-200 bg-amber-50 text-amber-700">
                                        <Clock className="h-3 w-3" />
                                        Draft
                                    </Badge>
                                )}
                            </div>
                            <h1 className="text-xl font-semibold tracking-tight text-[#0F1D3D] sm:text-2xl">
                                {activityItem.title}
                            </h1>
                            <p className="text-xs text-slate-500">
                                Perbarui jadwal, lokasi, uraian kegiatan, atau
                                status publikasi.
                            </p>
                        </div>

                        <div className="flex shrink-0 flex-wrap items-center gap-2">
                            {activityItem.publication_status ===
                                'published' && (
                                <Button
                                    asChild
                                    variant="outline"
                                    size="sm"
                                    className="border-[#2750B4]/30 bg-white text-xs font-medium text-[#2750B4] hover:bg-[#EAF0FF] dark:bg-white"
                                >
                                    <a
                                        href={kegiatanShow.url(
                                            activityItem.slug,
                                        )}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        Lihat di Portal
                                        <ExternalLink className="h-3.5 w-3.5" />
                                    </a>
                                </Button>
                            )}
                            <Button
                                asChild
                                variant="outline"
                                size="sm"
                                className="border-slate-200 bg-white text-xs font-medium text-[#0F1D3D] dark:bg-white"
                            >
                                <Link href={activitiesIndex()} prefetch>
                                    <ArrowLeft className="h-3.5 w-3.5" />
                                    Kembali ke Daftar
                                </Link>
                            </Button>
                        </div>
                    </div>
                </section>

                <ActivityForm
                    mode="edit"
                    categories={categories}
                    existingImageUrl={activityItem.image_url}
                    initialValues={{
                        title: activityItem.title,
                        slug: activityItem.slug,
                        category: activityItem.category,
                        summary: activityItem.summary,
                        description: activityItem.description,
                        activity_date: activityItem.activity_date,
                        date_label: activityItem.date_label ?? '',
                        start_time: activityItem.start_time ?? '',
                        end_time: activityItem.end_time ?? '',
                        time_label: activityItem.time_label ?? '',
                        location: activityItem.location,
                        organizer:
                            activityItem.organizer ?? 'Pemerintah Desa Pepe',
                        image_attribution: activityItem.image_attribution ?? '',
                        image_source_url: activityItem.image_source_url ?? '',
                        source_name: activityItem.source_name ?? '',
                        source_url: activityItem.source_url ?? '',
                        publication_status: activityItem.publication_status,
                        is_featured: activityItem.is_featured,
                    }}
                    submitRoute={activitiesUpdate(activityItem.id)}
                    cancelHref={activitiesIndex()}
                />
            </div>
        </>
    );
}
