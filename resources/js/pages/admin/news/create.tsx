import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { ArrowLeft, Newspaper } from 'lucide-react';
import { NewsForm } from '@/components/admin/news-form';
import { Button } from '@/components/ui/button';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    create as newsCreate,
    index as newsIndex,
    store as newsStore,
} from '@/routes/admin/news';

interface NewsCreateProps {
    categories: string[];
}

export default function AdminNewsCreate({ categories }: NewsCreateProps) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Dashboard Admin', href: adminDashboard() },
            { title: 'Berita & Pengumuman', href: newsIndex() },
            { title: 'Tambah Berita', href: newsCreate() },
        ],
    });

    return (
        <>
            <Head title="Tambah Berita — Admin PepePort" />

            <div className="space-y-6">
                <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div className="space-y-1.5">
                            <span className="inline-flex items-center gap-1.5 rounded-full bg-[#EAF0FF] px-3 py-1 text-[11px] font-semibold text-[#2750B4]">
                                <Newspaper className="h-3.5 w-3.5" />
                                Berita &amp; Pengumuman
                            </span>
                            <h1 className="text-xl font-semibold tracking-tight text-[#0F1D3D] sm:text-2xl">
                                Tambah Berita Baru
                            </h1>
                            <p className="max-w-2xl text-sm text-slate-600">
                                Buat artikel berita atau pengumuman baru untuk
                                warga Desa Pepe. Pilih status Draft untuk
                                menyimpan sementara atau Dipublikasikan agar
                                langsung tayang.
                            </p>
                        </div>

                        <Button
                            asChild
                            variant="outline"
                            size="sm"
                            className="shrink-0 border-slate-200 bg-white text-xs font-medium text-[#0F1D3D]"
                        >
                            <Link href={newsIndex()} prefetch>
                                <ArrowLeft className="h-3.5 w-3.5" />
                                Kembali ke Daftar
                            </Link>
                        </Button>
                    </div>
                </section>

                <NewsForm
                    mode="create"
                    categories={categories}
                    submitRoute={newsStore()}
                    cancelHref={newsIndex()}
                />
            </div>
        </>
    );
}
