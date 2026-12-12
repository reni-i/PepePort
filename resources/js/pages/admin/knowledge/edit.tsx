import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { ArrowLeft, Bot, CheckCircle2, Clock, ShieldCheck } from 'lucide-react';
import { KnowledgeForm } from '@/components/admin/knowledge-form';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    edit as knowledgeEdit,
    index as knowledgeIndex,
    update as knowledgeUpdate,
} from '@/routes/admin/knowledge';

interface AuditUser {
    id: number;
    name: string;
}

interface EditableKnowledge {
    id: number;
    slug: string;
    title: string;
    category: string;
    reference_url: string | null;
    keywords: string[];
    summary: string;
    content: string | null;
    is_verified: boolean;
    is_active: boolean;
    source_type: string;
    verified_at: string | null;
    created_at: string | null;
    updated_at: string | null;
    creator: AuditUser | null;
    updater: AuditUser | null;
    verifier: AuditUser | null;
}

interface KnowledgeEditProps {
    knowledge: EditableKnowledge;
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

export default function KnowledgeEdit({ knowledge }: KnowledgeEditProps) {
    setLayoutProps({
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
                title: 'Edit Knowledge',
                href: knowledgeEdit(knowledge.id),
            },
        ],
    });

    return (
        <>
            <Head title={`Edit: ${knowledge.title}`} />

            <div className="space-y-6">
                <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div className="space-y-1.5">
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="inline-flex items-center gap-1.5 rounded-full bg-[#EAF0FF] px-3 py-1 text-[11px] font-semibold text-[#2750B4]">
                                    <Bot className="h-3.5 w-3.5" />
                                    Edit Basis Pengetahuan
                                </span>
                                {knowledge.is_verified ? (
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
                                        knowledge.is_active
                                            ? 'border-[#2750B4]/20 bg-[#EAF0FF] text-[#2750B4]'
                                            : 'border-slate-200 bg-slate-100 text-slate-600'
                                    }
                                >
                                    {knowledge.is_active ? 'Aktif' : 'Nonaktif'}
                                </Badge>
                            </div>
                            <h1 className="text-xl font-semibold tracking-tight text-[#1B2434] sm:text-2xl">
                                {knowledge.title}
                            </h1>
                            <p className="max-w-2xl text-sm text-slate-600">
                                Perbarui rincian materi untuk PepeBot. Perubahan
                                status verifikasi resmi hanya dapat dilakukan
                                melalui aksi verifikasi pada halaman daftar.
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

                <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                    <div className="mb-3 flex items-center gap-2 text-xs font-semibold text-[#1B2434]">
                        <ShieldCheck className="h-4 w-4 text-[#2750B4]" />
                        <span>Informasi Audit &amp; Sumber</span>
                    </div>
                    <dl className="grid gap-3 text-xs sm:grid-cols-2 lg:grid-cols-4">
                        <div className="rounded-lg bg-[#F7F8FA] px-3.5 py-2.5">
                            <dt className="text-slate-500">Pembuat</dt>
                            <dd className="mt-0.5 font-medium text-[#1B2434]">
                                {knowledge.creator?.name ?? 'Sistem / Seeder'}
                            </dd>
                        </div>
                        <div className="rounded-lg bg-[#F7F8FA] px-3.5 py-2.5">
                            <dt className="text-slate-500">
                                Pengubah Terakhir
                            </dt>
                            <dd className="mt-0.5 font-medium text-[#1B2434]">
                                {knowledge.updater?.name ?? 'Belum tercatat'}
                            </dd>
                        </div>
                        <div className="rounded-lg bg-[#F7F8FA] px-3.5 py-2.5">
                            <dt className="text-slate-500">Verifikator</dt>
                            <dd className="mt-0.5 font-medium text-[#1B2434]">
                                {knowledge.verifier
                                    ? `${knowledge.verifier.name} (${formatAuditDate(knowledge.verified_at)})`
                                    : 'Belum diverifikasi'}
                            </dd>
                        </div>
                        <div className="rounded-lg bg-[#F7F8FA] px-3.5 py-2.5">
                            <dt className="text-slate-500">
                                Sumber &amp; Pembaruan
                            </dt>
                            <dd className="mt-0.5 font-medium text-[#1B2434]">
                                {knowledge.source_type} •{' '}
                                {formatAuditDate(knowledge.updated_at)}
                            </dd>
                        </div>
                    </dl>
                </section>

                <KnowledgeForm
                    mode="edit"
                    initialValues={{
                        title: knowledge.title,
                        slug: knowledge.slug,
                        category: knowledge.category,
                        reference_url: knowledge.reference_url ?? '',
                        keywords: knowledge.keywords ?? [],
                        summary: knowledge.summary,
                        content: knowledge.content ?? '',
                        is_active: knowledge.is_active,
                    }}
                    submitRoute={knowledgeUpdate(knowledge.id)}
                    cancelHref={knowledgeIndex()}
                />
            </div>
        </>
    );
}
