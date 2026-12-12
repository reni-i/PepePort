import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { ArrowLeft, CalendarDays } from 'lucide-react';
import { ActivityForm } from '@/components/admin/activity-form';
import { Button } from '@/components/ui/button';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    create as activitiesCreate,
    index as activitiesIndex,
    store as activitiesStore,
} from '@/routes/admin/activities';

interface ActivityCreateProps {
    categories: string[];
}

export default function AdminActivityCreate({
    categories,
}: ActivityCreateProps) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Dashboard Admin', href: adminDashboard() },
            { title: 'Kegiatan Desa', href: activitiesIndex() },
            { title: 'Tambah Kegiatan', href: activitiesCreate() },
        ],
    });

    return (
        <>
            <Head title="Tambah Kegiatan Desa — Admin PepePort" />

            <div className="space-y-6">
                <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div className="space-y-1.5">
                            <span className="inline-flex items-center gap-1.5 rounded-full bg-[#EAF0FF] px-3 py-1 text-[11px] font-semibold text-[#2750B4]">
                                <CalendarDays className="h-3.5 w-3.5" />
                                Kegiatan Desa
                            </span>
                            <h1 className="text-xl font-semibold tracking-tight text-[#0F1D3D] sm:text-2xl">
                                Tambah Kegiatan Baru
                            </h1>
                            <p className="max-w-2xl text-sm text-slate-600">
                                Catat agenda kegiatan mendatang maupun
                                dokumentasi kegiatan Desa Pepe yang telah
                                terlaksana. Gunakan status Draft untuk menyimpan
                                sementara sebelum tayang ke portal warga.
                            </p>
                        </div>

                        <Button
                            asChild
                            variant="outline"
                            size="sm"
                            className="shrink-0 border-slate-200 bg-white text-xs font-medium text-[#0F1D3D] dark:bg-white"
                        >
                            <Link href={activitiesIndex()} prefetch>
                                <ArrowLeft className="h-3.5 w-3.5" />
                                Kembali ke Daftar
                            </Link>
                        </Button>
                    </div>
                </section>

                <ActivityForm
                    mode="create"
                    categories={categories}
                    submitRoute={activitiesStore()}
                    cancelHref={activitiesIndex()}
                />
            </div>
        </>
    );
}
