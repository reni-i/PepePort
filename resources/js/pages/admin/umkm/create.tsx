import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, ShieldAlert, Store } from 'lucide-react';
import { UmkmForm } from '@/components/admin/umkm-form';
import type { UmkmOption } from '@/components/admin/umkm-status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    create as umkmCreate,
    index as umkmIndex,
    store as umkmStore,
} from '@/routes/admin/umkm';

interface AdminUmkmCreateProps {
    categories: string[];
    discoverySources: UmkmOption[];
    verificationStatuses: UmkmOption[];
}

export default function AdminUmkmCreate({
    categories,
    discoverySources,
    verificationStatuses,
}: AdminUmkmCreateProps) {
    return (
        <>
            <Head title="Tambah UMKM Desa" />

            <div className="space-y-6">
                <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div className="space-y-1.5">
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="inline-flex items-center gap-1.5 rounded-full bg-[#EAF0FF] px-3 py-1 text-[11px] font-semibold text-[#2750B4]">
                                    <Store className="h-3.5 w-3.5" />
                                    Kelola UMKM Desa
                                </span>
                                <Badge className="border-amber-200 bg-amber-50 text-amber-700">
                                    <ShieldAlert className="h-3 w-3" />
                                    Bawaan: Kandidat / Belum Tayang Publik
                                </Badge>
                            </div>
                            <h1 className="text-xl font-semibold tracking-tight text-[#1B2434] sm:text-2xl">
                                Tambah Data UMKM
                            </h1>
                            <p className="max-w-2xl text-sm text-slate-600">
                                Catat informasi usaha beserta sumber penemuan.
                                Kontak publik tidak akan diaktifkan secara
                                otomatis.
                            </p>
                        </div>

                        <Button
                            asChild
                            variant="outline"
                            size="sm"
                            className="shrink-0 border-slate-200 bg-white text-xs font-medium text-[#1B2434]"
                        >
                            <Link href={umkmIndex()} prefetch>
                                <ArrowLeft className="h-3.5 w-3.5" />
                                Kembali ke Daftar
                            </Link>
                        </Button>
                    </div>
                </section>

                <UmkmForm
                    mode="create"
                    categories={categories}
                    discoverySources={discoverySources}
                    verificationStatuses={verificationStatuses}
                    submitRoute={umkmStore()}
                    cancelHref={umkmIndex()}
                />
            </div>
        </>
    );
}

AdminUmkmCreate.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard Admin',
            href: adminDashboard(),
        },
        {
            title: 'Kelola UMKM',
            href: umkmIndex(),
        },
        {
            title: 'Tambah UMKM',
            href: umkmCreate(),
        },
    ],
};
