import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Bot, Clock } from 'lucide-react';
import { KnowledgeForm } from '@/components/admin/knowledge-form';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    create as knowledgeCreate,
    index as knowledgeIndex,
    store as knowledgeStore,
} from '@/routes/admin/knowledge';

export default function KnowledgeCreate() {
    return (
        <>
            <Head title="Tambah Basis Pengetahuan" />

            <div className="space-y-6">
                <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div className="space-y-1.5">
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="inline-flex items-center gap-1.5 rounded-full bg-[#EAF0FF] px-3 py-1 text-[11px] font-semibold text-[#2750B4]">
                                    <Bot className="h-3.5 w-3.5" />
                                    Basis Pengetahuan PepeBot
                                </span>
                                <Badge className="border-amber-200 bg-amber-50 text-amber-700">
                                    <Clock className="h-3 w-3" />
                                    Awal: Belum Terverifikasi
                                </Badge>
                            </div>
                            <h1 className="text-xl font-semibold tracking-tight text-[#1B2434] sm:text-2xl">
                                Tambah Basis Pengetahuan
                            </h1>
                            <p className="max-w-2xl text-sm text-slate-600">
                                Entri baru akan disimpan dengan status belum
                                terverifikasi. Verifikasi resmi dapat dilakukan
                                setelahnya melalui daftar basis pengetahuan.
                            </p>
                        </div>

                        <Button
                            asChild
                            variant="outline"
                            size="sm"
                            className="shrink-0 border-slate-200 bg-white text-xs font-medium text-[#1B2434]"
                        >
                            <Link href={knowledgeIndex()} prefetch>
                                <ArrowLeft className="h-3.5 w-3.5" />
                                Kembali ke Daftar
                            </Link>
                        </Button>
                    </div>
                </section>

                <KnowledgeForm
                    mode="create"
                    initialValues={{ is_active: true }}
                    submitRoute={knowledgeStore()}
                    cancelHref={knowledgeIndex()}
                />
            </div>
        </>
    );
}

KnowledgeCreate.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard Admin',
            href: adminDashboard(),
        },
        {
            title: 'Basis Pengetahuan PepeBot',
            href: knowledgeIndex(),
        },
        {
            title: 'Tambah Knowledge',
            href: knowledgeCreate(),
        },
    ],
};
