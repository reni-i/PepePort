import { Head, Link, router, setLayoutProps } from '@inertiajs/react';
import {
    Archive,
    CheckCircle2,
    Clock,
    ImageIcon,
    Newspaper,
    Pencil,
    Plus,
    RotateCcw,
    Search,
    Star,
    Trash2,
    X,
} from 'lucide-react';
import { useEffect, useRef, useState, type FormEvent } from 'react';
import {
    Pagination,
    type PaginationLinkItem,
} from '@/components/admin/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    create as newsCreate,
    destroy as newsDestroy,
    edit as newsEdit,
    forceDestroy as newsForceDestroy,
    index as newsIndex,
    restore as newsRestore,
} from '@/routes/admin/news';

interface UpdaterSummary {
    id: number;
    name: string;
}

interface NewsListItem {
    id: number;
    title: string;
    slug: string;
    category: string;
    image_url: string | null;
    published_at: string | null;
    published_date: string | null;
    status: 'draft' | 'published';
    is_featured: boolean;
    updated_at: string | null;
    deleted_at: string | null;
    updater: UpdaterSummary | null;
}

interface PaginatedNews {
    data: NewsListItem[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLinkItem[];
}

interface NewsFilters {
    search: string;
    category: string;
    status: string;
}

interface AdminNewsIndexProps {
    news: PaginatedNews;
    categories: string[];
    filters: NewsFilters;
}

type ActionType = 'destroy' | 'restore' | 'force-destroy';

function formatShortDate(isoDate: string | null): string {
    if (!isoDate) {
        return '-';
    }

    const parsed = new Date(isoDate);

    if (Number.isNaN(parsed.getTime())) {
        return '-';
    }

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(parsed);
}

export default function AdminNewsIndex({
    news,
    categories,
    filters,
}: AdminNewsIndexProps) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Dashboard Admin', href: adminDashboard() },
            { title: 'Berita & Pengumuman', href: newsIndex() },
        ],
    });

    const [searchInput, setSearchInput] = useState(filters.search);
    const [pendingAction, setPendingAction] = useState<{
        type: ActionType;
        item: NewsListItem;
    } | null>(null);
    const [isProcessing, setIsProcessing] = useState(false);

    const searchInputRef = useRef(filters.search);

    useEffect(() => {
        searchInputRef.current = filters.search;
        setSearchInput(filters.search);
    }, [filters.search]);

    const applyFilters = (next: Partial<NewsFilters>) => {
        const merged: NewsFilters = {
            search: next.search ?? searchInput,
            category: next.category ?? filters.category,
            status: next.status ?? filters.status,
        };

        const query = Object.fromEntries(
            Object.entries(merged).filter(([key, value]) => {
                if (key === 'search') {
                    return value.trim() !== '';
                }

                return value !== 'all' && value !== '';
            }),
        );

        router.get(newsIndex.url(), query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const handleSearchSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        applyFilters({ search: searchInput });
    };

    const handleResetFilters = () => {
        setSearchInput('');
        router.get(newsIndex.url(), {}, { preserveScroll: true });
    };

    const hasActiveFilter =
        filters.search.trim() !== '' ||
        filters.category !== 'all' ||
        filters.status !== 'all';

    const confirmAction = () => {
        if (!pendingAction || isProcessing) {
            return;
        }

        const { type, item } = pendingAction;
        setIsProcessing(true);

        const options = {
            preserveScroll: true,
            onFinish: () => {
                setIsProcessing(false);
                setPendingAction(null);
            },
        };

        if (type === 'destroy') {
            router.delete(newsDestroy.url(item.id), options);
        } else if (type === 'restore') {
            router.post(newsRestore.url(item.id), {}, options);
        } else {
            router.delete(newsForceDestroy.url(item.id), options);
        }
    };

    const renderStatusBadge = (item: NewsListItem) => {
        if (item.deleted_at !== null) {
            return (
                <Badge className="border-slate-300 bg-slate-100 text-slate-700">
                    <Archive className="h-3 w-3" />
                    Arsip Terhapus
                </Badge>
            );
        }

        if (item.status === 'published') {
            return (
                <Badge className="border-emerald-200 bg-emerald-50 text-emerald-700">
                    <CheckCircle2 className="h-3 w-3" />
                    Dipublikasikan
                </Badge>
            );
        }

        return (
            <Badge className="border-amber-200 bg-amber-50 text-amber-700">
                <Clock className="h-3 w-3" />
                Draft
            </Badge>
        );
    };

    return (
        <>
            <Head title="Berita & Pengumuman — Admin PepePort" />

            <div className="space-y-6">
                {/* Header Card */}
                <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div className="space-y-1.5">
                            <span className="inline-flex items-center gap-1.5 rounded-full bg-[#EAF0FF] px-3 py-1 text-[11px] font-semibold text-[#2750B4]">
                                <Newspaper className="h-3.5 w-3.5" />
                                Konten Portal Desa
                            </span>
                            <h1 className="text-xl font-semibold tracking-tight text-[#0F1D3D] sm:text-2xl">
                                Berita &amp; Pengumuman
                            </h1>
                            <p className="max-w-2xl text-sm text-slate-600">
                                Kelola artikel berita dan pengumuman resmi Desa
                                Pepe. Hanya berita berstatus{' '}
                                <span className="font-semibold text-[#0F1D3D]">
                                    Dipublikasikan
                                </span>{' '}
                                yang tampil pada portal warga.
                            </p>
                        </div>

                        <Button
                            asChild
                            className="shrink-0 bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E3F91]"
                        >
                            <Link href={newsCreate()} prefetch>
                                <Plus className="h-4 w-4" />
                                Tambah Berita
                            </Link>
                        </Button>
                    </div>
                </section>

                {/* Filter & Search Bar */}
                <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                    <div className="flex flex-col gap-3 lg:flex-row lg:items-center">
                        <form
                            onSubmit={handleSearchSubmit}
                            className="flex flex-1 items-center gap-2"
                        >
                            <div className="relative flex-1">
                                <Search className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                <Input
                                    value={searchInput}
                                    onChange={(event) =>
                                        setSearchInput(event.target.value)
                                    }
                                    placeholder="Cari judul berita..."
                                    aria-label="Cari judul berita"
                                    className="border-slate-200 bg-white pl-9 text-sm text-[#1B2434] focus-visible:border-[#2750B4]"
                                />
                            </div>
                            <Button
                                type="submit"
                                variant="secondary"
                                className="shrink-0 bg-[#0F1D3D] text-xs font-semibold text-white hover:bg-[#1A2F5E]"
                            >
                                Cari
                            </Button>
                        </form>

                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:flex lg:items-center">
                            <Select
                                value={filters.category}
                                onValueChange={(value) =>
                                    applyFilters({ category: value })
                                }
                            >
                                <SelectTrigger
                                    aria-label="Filter kategori"
                                    className="w-full border-slate-200 bg-white text-xs font-medium text-[#0F1D3D] lg:w-44 dark:bg-white"
                                >
                                    <SelectValue placeholder="Semua Kategori" />
                                </SelectTrigger>
                                <SelectContent className="bg-white text-[#0F1D3D]">
                                    <SelectItem value="all">
                                        Semua Kategori
                                    </SelectItem>
                                    {categories.map((category) => (
                                        <SelectItem
                                            key={category}
                                            value={category}
                                        >
                                            {category}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>

                            <Select
                                value={filters.status}
                                onValueChange={(value) =>
                                    applyFilters({ status: value })
                                }
                            >
                                <SelectTrigger
                                    aria-label="Filter status publikasi"
                                    className="w-full border-slate-200 bg-white text-xs font-medium text-[#0F1D3D] lg:w-48 dark:bg-white"
                                >
                                    <SelectValue placeholder="Semua Status" />
                                </SelectTrigger>
                                <SelectContent className="bg-white text-[#0F1D3D]">
                                    <SelectItem value="all">
                                        Semua Status
                                    </SelectItem>
                                    <SelectItem value="published">
                                        Dipublikasikan
                                    </SelectItem>
                                    <SelectItem value="draft">Draft</SelectItem>
                                    <SelectItem value="trashed">
                                        Arsip Terhapus
                                    </SelectItem>
                                </SelectContent>
                            </Select>

                            {hasActiveFilter && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    onClick={handleResetFilters}
                                    className="text-xs font-medium text-slate-600 hover:text-[#0F1D3D]"
                                >
                                    <X className="h-3.5 w-3.5" />
                                    Reset
                                </Button>
                            )}
                        </div>
                    </div>
                </section>

                {/* News List */}
                <section className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xs">
                    {news.data.length === 0 ? (
                        <div className="flex flex-col items-center justify-center px-6 py-16 text-center">
                            <div className="flex h-12 w-12 items-center justify-center rounded-xl bg-[#EAF0FF] text-[#2750B4]">
                                <Newspaper className="h-6 w-6" />
                            </div>
                            <h2 className="mt-4 text-base font-semibold text-[#0F1D3D]">
                                Tidak ada berita ditemukan
                            </h2>
                            <p className="mt-1 max-w-md text-xs text-slate-500 sm:text-sm">
                                {hasActiveFilter
                                    ? 'Coba ubah kata kunci pencarian atau pilih filter kategori dan status lainnya.'
                                    : 'Mulai tambahkan berita atau pengumuman resmi pertama untuk warga Desa Pepe.'}
                            </p>
                            {hasActiveFilter ? (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={handleResetFilters}
                                    className="mt-5 text-xs font-semibold"
                                >
                                    Reset Filter
                                </Button>
                            ) : (
                                <Button
                                    asChild
                                    size="sm"
                                    className="mt-5 bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E3F91]"
                                >
                                    <Link href={newsCreate()} prefetch>
                                        <Plus className="h-4 w-4" />
                                        Tambah Berita
                                    </Link>
                                </Button>
                            )}
                        </div>
                    ) : (
                        <>
                            {/* Desktop Table */}
                            <div className="hidden md:block">
                                <Table className="w-full table-fixed">
                                    <TableHeader className="bg-[#F7F8FA]">
                                        <TableRow className="border-slate-200 hover:bg-transparent">
                                            <TableHead className="w-[38%] px-4 py-3.5 text-xs font-semibold text-[#0F1D3D]">
                                                Berita
                                            </TableHead>
                                            <TableHead className="w-[14%] px-3 py-3.5 text-xs font-semibold text-[#0F1D3D]">
                                                Kategori
                                            </TableHead>
                                            <TableHead className="w-[12%] px-3 py-3.5 text-xs font-semibold text-[#0F1D3D]">
                                                Tanggal
                                            </TableHead>
                                            <TableHead className="w-[15%] px-3 py-3.5 text-xs font-semibold text-[#0F1D3D]">
                                                Status
                                            </TableHead>
                                            <TableHead className="w-[21%] px-4 py-3.5 text-right text-xs font-semibold text-[#0F1D3D]">
                                                Aksi
                                            </TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {news.data.map((item) => (
                                            <TableRow
                                                key={item.id}
                                                className="border-slate-100 hover:bg-slate-50/70"
                                            >
                                                <TableCell className="px-4 py-3.5 align-middle">
                                                    <div className="flex min-w-0 items-center gap-3">
                                                        {item.image_url ? (
                                                            <img
                                                                src={
                                                                    item.image_url
                                                                }
                                                                alt={item.title}
                                                                className="h-11 w-16 shrink-0 rounded-lg border border-slate-200 object-cover"
                                                            />
                                                        ) : (
                                                            <div className="flex h-11 w-16 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-[#F7F8FA] text-slate-400">
                                                                <ImageIcon className="h-4.5 w-4.5" />
                                                            </div>
                                                        )}
                                                        <div className="min-w-0 flex-1 space-y-1">
                                                            <p className="truncate text-sm font-semibold text-[#0F1D3D]">
                                                                {item.title}
                                                            </p>
                                                            <div className="flex items-center gap-2 text-[11px] text-slate-500">
                                                                <span className="min-w-0 truncate font-mono">
                                                                    /{item.slug}
                                                                </span>
                                                                {item.is_featured && (
                                                                    <span className="inline-flex shrink-0 items-center gap-1 rounded bg-[#EAF0FF] px-1.5 py-0.5 text-[10px] font-semibold text-[#2750B4]">
                                                                        <Star className="h-2.5 w-2.5 fill-current" />
                                                                        Sorotan
                                                                    </span>
                                                                )}
                                                            </div>
                                                        </div>
                                                    </div>
                                                </TableCell>
                                                <TableCell className="px-3 py-3.5 align-middle whitespace-nowrap">
                                                    <span className="inline-flex rounded-md bg-[#EAF0FF] px-2 py-0.5 text-[11px] font-medium text-[#2750B4]">
                                                        {item.category}
                                                    </span>
                                                </TableCell>
                                                <TableCell className="px-3 py-3.5 align-middle text-xs font-medium whitespace-nowrap text-slate-600">
                                                    {formatShortDate(
                                                        item.published_at,
                                                    )}
                                                </TableCell>
                                                <TableCell className="px-3 py-3.5 align-middle whitespace-nowrap">
                                                    {renderStatusBadge(item)}
                                                </TableCell>
                                                <TableCell className="px-4 py-3.5 text-right align-middle whitespace-nowrap">
                                                    <div className="inline-flex items-center justify-end gap-1.5">
                                                        {item.deleted_at ===
                                                        null ? (
                                                            <>
                                                                <Button
                                                                    asChild
                                                                    variant="outline"
                                                                    size="sm"
                                                                    className="h-8 border-slate-200 bg-white px-2.5 text-xs font-medium text-[#0F1D3D] hover:border-[#2750B4] hover:bg-[#EAF0FF]/50 hover:text-[#2750B4]"
                                                                >
                                                                    <Link
                                                                        href={newsEdit(
                                                                            item.id,
                                                                        )}
                                                                        prefetch
                                                                    >
                                                                        <Pencil className="h-3.5 w-3.5" />
                                                                        Edit
                                                                    </Link>
                                                                </Button>
                                                                <Button
                                                                    type="button"
                                                                    variant="outline"
                                                                    size="sm"
                                                                    onClick={() =>
                                                                        setPendingAction(
                                                                            {
                                                                                type: 'destroy',
                                                                                item,
                                                                            },
                                                                        )
                                                                    }
                                                                    className="h-8 border-red-200 bg-white px-2.5 text-xs font-medium text-red-600 hover:bg-red-50 hover:text-red-700"
                                                                >
                                                                    <Trash2 className="h-3.5 w-3.5" />
                                                                    Hapus
                                                                </Button>
                                                            </>
                                                        ) : (
                                                            <>
                                                                <Button
                                                                    type="button"
                                                                    variant="outline"
                                                                    size="sm"
                                                                    onClick={() =>
                                                                        setPendingAction(
                                                                            {
                                                                                type: 'restore',
                                                                                item,
                                                                            },
                                                                        )
                                                                    }
                                                                    className="h-8 border-slate-200 bg-white px-2 text-xs font-medium text-[#0F1D3D]"
                                                                >
                                                                    <RotateCcw className="h-3.5 w-3.5" />
                                                                    Pulihkan
                                                                </Button>
                                                                <Button
                                                                    type="button"
                                                                    variant="outline"
                                                                    size="sm"
                                                                    onClick={() =>
                                                                        setPendingAction(
                                                                            {
                                                                                type: 'force-destroy',
                                                                                item,
                                                                            },
                                                                        )
                                                                    }
                                                                    className="h-8 border-red-200 bg-white px-2 text-xs font-medium text-red-600 hover:bg-red-50 hover:text-red-700"
                                                                >
                                                                    <Trash2 className="h-3.5 w-3.5" />
                                                                    Hapus
                                                                    Permanen
                                                                </Button>
                                                            </>
                                                        )}
                                                    </div>
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>

                            {/* Mobile Cards */}
                            <div className="divide-y divide-slate-100 md:hidden">
                                {news.data.map((item) => (
                                    <article key={item.id} className="p-4">
                                        <div className="flex items-start gap-3">
                                            {item.image_url ? (
                                                <img
                                                    src={item.image_url}
                                                    alt={item.title}
                                                    className="h-16 w-20 shrink-0 rounded-lg border border-slate-200 object-cover"
                                                />
                                            ) : (
                                                <div className="flex h-16 w-20 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-[#F7F8FA] text-slate-400">
                                                    <ImageIcon className="h-5 w-5" />
                                                </div>
                                            )}

                                            <div className="min-w-0 flex-1 space-y-1.5">
                                                <div className="flex flex-wrap items-center gap-1.5">
                                                    <span className="rounded bg-[#EAF0FF] px-2 py-0.5 text-[11px] font-medium text-[#2750B4]">
                                                        {item.category}
                                                    </span>
                                                    {renderStatusBadge(item)}
                                                </div>
                                                <h3 className="line-clamp-2 text-sm font-semibold text-[#0F1D3D]">
                                                    {item.title}
                                                </h3>
                                                <p className="text-[11px] text-slate-500">
                                                    {formatShortDate(
                                                        item.published_at,
                                                    )}
                                                </p>
                                            </div>
                                        </div>

                                        <div className="mt-3 flex items-center justify-end gap-2 border-t border-slate-100 pt-3">
                                            {item.deleted_at === null ? (
                                                <>
                                                    <Button
                                                        asChild
                                                        variant="outline"
                                                        size="sm"
                                                        className="h-8 border-slate-200 bg-white px-3 text-xs font-medium text-[#0F1D3D] hover:bg-slate-50"
                                                    >
                                                        <Link
                                                            href={newsEdit(
                                                                item.id,
                                                            )}
                                                            prefetch
                                                        >
                                                            <Pencil className="h-3.5 w-3.5" />
                                                            Edit
                                                        </Link>
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() =>
                                                            setPendingAction({
                                                                type: 'destroy',
                                                                item,
                                                            })
                                                        }
                                                        className="h-8 border-red-200 bg-white px-3 text-xs font-medium text-red-600 hover:bg-red-50"
                                                    >
                                                        <Trash2 className="h-3.5 w-3.5" />
                                                        Hapus
                                                    </Button>
                                                </>
                                            ) : (
                                                <>
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() =>
                                                            setPendingAction({
                                                                type: 'restore',
                                                                item,
                                                            })
                                                        }
                                                        className="h-8 border-slate-200 bg-white px-3 text-xs font-medium text-[#0F1D3D]"
                                                    >
                                                        <RotateCcw className="h-3.5 w-3.5" />
                                                        Pulihkan
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() =>
                                                            setPendingAction({
                                                                type: 'force-destroy',
                                                                item,
                                                            })
                                                        }
                                                        className="h-8 border-red-200 bg-white px-3 text-xs font-medium text-red-600 hover:bg-red-50"
                                                    >
                                                        <Trash2 className="h-3.5 w-3.5" />
                                                        Hapus Permanen
                                                    </Button>
                                                </>
                                            )}
                                        </div>
                                    </article>
                                ))}
                            </div>

                            {news.last_page > 1 && (
                                <div className="border-t border-slate-200 bg-[#F7F8FA]/60 px-5 py-4">
                                    <Pagination
                                        links={news.links}
                                        from={news.from}
                                        to={news.to}
                                        total={news.total}
                                    />
                                </div>
                            )}
                        </>
                    )}
                </section>
            </div>

            {/* Confirmation Dialog */}
            <Dialog
                open={pendingAction !== null}
                onOpenChange={(open) => {
                    if (!open && !isProcessing) {
                        setPendingAction(null);
                    }
                }}
            >
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle className="text-[#0F1D3D]">
                            {pendingAction?.type === 'destroy' &&
                                'Hapus Berita'}
                            {pendingAction?.type === 'restore' &&
                                'Pulihkan Berita'}
                            {pendingAction?.type === 'force-destroy' &&
                                'Hapus Berita Permanen'}
                        </DialogTitle>
                        <DialogDescription className="text-slate-600">
                            {pendingAction?.type === 'destroy' &&
                                `Berita "${pendingAction.item.title}" akan dipindahkan ke arsip terhapus dan tidak lagi ditampilkan pada portal publik.`}
                            {pendingAction?.type === 'restore' &&
                                `Berita "${pendingAction.item.title}" akan dipulihkan dengan status Draft sehingga dapat ditinjau ulang sebelum dipublikasikan.`}
                            {pendingAction?.type === 'force-destroy' &&
                                `Berita "${pendingAction.item.title}" akan dihapus permanen dari database dan gambar yang tidak dipakai berita lain ikut dibersihkan.`}
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter className="gap-2 sm:gap-0">
                        <Button
                            type="button"
                            variant="outline"
                            disabled={isProcessing}
                            onClick={() => setPendingAction(null)}
                        >
                            Batal
                        </Button>
                        <Button
                            type="button"
                            variant={
                                pendingAction?.type === 'restore'
                                    ? 'default'
                                    : 'destructive'
                            }
                            disabled={isProcessing}
                            onClick={confirmAction}
                        >
                            {isProcessing
                                ? 'Memproses...'
                                : pendingAction?.type === 'restore'
                                  ? 'Ya, Pulihkan'
                                  : 'Ya, Hapus'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}
