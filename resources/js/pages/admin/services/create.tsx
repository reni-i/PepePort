import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, ClipboardList, Clock } from 'lucide-react';
import { ServiceForm } from '@/components/admin/service-form';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    create as servicesCreate,
    index as servicesIndex,
    store as servicesStore,
} from '@/routes/admin/services';

interface ServicesCreateProps {
    categories: string[];
}

export default function ServicesCreate({ categories }: ServicesCreateProps) {
    return (
        <>
            <Head title="Tambah Layanan Desa" />

            <div className="space-y-6">
                <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div className="space-y-1.5">
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="inline-flex items-center gap-1.5 rounded-full bg-[#EAF0FF] px-3 py-1 text-[11px] font-semibold text-[#2750B4]">
                                    <ClipboardList className="h-3.5 w-3.5" />
                                    Katalog Layanan Desa
                                </span>
                                <Badge className="border-amber-200 bg-amber-50 text-amber-700">
                                    <Clock className="h-3 w-3" />
                                    Awal: Belum Terverifikasi
                                </Badge>
                            </div>
                            <h1 className="text-xl font-semibold tracking-tight text-[#1B2434] sm:text-2xl">
                                Tambah Layanan Desa
                            </h1>
                            <p className="max-w-2xl text-sm text-slate-600">
                                Layanan baru disimpan dengan status belum
                                terverifikasi. Verifikasi resmi dapat dilakukan
                                setelahnya melalui daftar layanan desa.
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

                <ServiceForm
                    mode="create"
                    categories={categories}
                    initialValues={{ is_active: true, is_featured: false }}
                    submitRoute={servicesStore()}
                    cancelHref={servicesIndex()}
                />
            </div>
        </>
    );
}

ServicesCreate.layout = {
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
            title: 'Tambah Layanan',
            href: servicesCreate(),
        },
    ],
};
