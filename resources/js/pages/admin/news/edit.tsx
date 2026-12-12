import { Head, Link, setLayoutProps } from '@inertiajs/react';
import {
    ArrowLeft,
    CheckCircle2,
    Clock,
    ExternalLink,
    Newspaper,
} from 'lucide-react';
import { NewsForm } from '@/components/admin/news-form';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    edit as newsEdit,
    index as newsIndex,
    update as newsUpdate,
} from '@/routes/admin/news';
import { show as beritaShow } from '@/routes/berita';

interface AuditUser {
    id: number;
    name: string;
}

interface EditableNewsItem {
    id: number;
    title: string;
    slug: string;
    category: string;
    excerpt: string;
    content: string;
    image_url: string | null;
    image_attribution: string | null;
    published_at: string;
    status: 'draft' | 'published';
    author: string;
    source_name: string | null;
    source_url: string | null;
    is_featured: boolean;
    created_at: string | null;
    updated_at: string | null;
    creator: AuditUser | null;
    updater: AuditUser | null;
}

interface AdminNewsEditProps {
    newsItem: EditableNewsItem;
    categories: string[];
}

export default function AdminNewsEdit({
    newsItem,
    categories,
}: AdminNewsEditProps) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Dashboard Admin', href: adminDashboard() },
            { title: 'Berita & Pengumuman', href: newsIndex() },
            { title: 'Edit Berita', href: newsEdit(newsItem.id) },
        ],
    });

    return (
        <>
            <Head title={`Edit Berita: ${newsItem.title}`} />

            <div className="space-y-6">
                <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div className="space-y-1.5">
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="inline-flex items-center gap-1.5 rounded-full bg-[#EAF0FF] px-3 py-1 text-[11px] font-semibold text-[#2750B4]">
                                    <Newspaper className="h-3.5 w-3.5" />
                                    Edit Berita
                                </span>
                                {newsItem.status === 'published' ? (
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
                                {newsItem.title}
                            </h1>
                            <p className="text-xs text-slate-500">
                                Perbarui isi berita, gambar utama, atau status
                                publikasi.
                            </p>
                        </div>

                        <div className="flex shrink-0 flex-wrap items-center gap-2">
                            {newsItem.status === 'published' && (
                                <Button
                                    asChild
                                    variant="outline"
                                    size="sm"
                                    className="border-[#2750B4]/30 bg-white text-xs font-medium text-[#2750B4] hover:bg-[#EAF0FF]"
                                >
                                    <a
                                        href={beritaShow.url(newsItem.slug)}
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
                                className="border-slate-200 bg-white text-xs font-medium text-[#0F1D3D]"
                            >
                                <Link href={newsIndex()} prefetch>
                                    <ArrowLeft className="h-3.5 w-3.5" />
                                    Kembali ke Daftar
                                </Link>
                            </Button>
                        </div>
                    </div>
                </section>

                <NewsForm
                    mode="edit"
                    categories={categories}
                    existingImageUrl={newsItem.image_url}
                    initialValues={{
                        title: newsItem.title,
                        slug: newsItem.slug,
                        category: newsItem.category,
                        excerpt: newsItem.excerpt,
                        content: newsItem.content,
                        published_at: newsItem.published_at,
                        status: newsItem.status,
                        author: newsItem.author ?? 'Admin Desa Pepe',
                        source_name: newsItem.source_name ?? '',
                        source_url: newsItem.source_url ?? '',
                        is_featured: newsItem.is_featured,
                    }}
                    submitRoute={newsUpdate(newsItem.id)}
                    cancelHref={newsIndex()}
                />
            </div>
        </>
    );
}
