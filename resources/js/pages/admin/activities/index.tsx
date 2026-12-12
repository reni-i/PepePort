import { Head, Link, router, setLayoutProps } from '@inertiajs/react';
import {
    Archive,
    CalendarCheck2,
    CalendarClock,
    CalendarDays,
    CheckCircle2,
    Clock,
    ImageIcon,
    MapPin,
    Pencil,
    Plus,
    RotateCcw,
    Search,
    Star,
    Trash2,
    X,
} from 'lucide-react';
import { useEffect, useState, type FormEvent } from 'react';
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
    create as activitiesCreate,
    destroy as activitiesDestroy,
    edit as activitiesEdit,
    forceDestroy as activitiesForceDestroy,
    index as activitiesIndex,
    restore as activitiesRestore,
} from '@/routes/admin/activities';

interface UpdaterSummary {
    id: number;
    name: string;
}

interface ActivityListItem {
    id: number;
    title: string;
    slug: string;
    category: string;
    image_url: string | null;
    activity_date: string | null;
    date_display: string | null;
    time_display: string;
    location: string;
    publication_status: 'draft' | 'published';
    time_status: 'akan_datang' | 'selesai';
    is_featured: boolean;
    updated_at: string | null;
    deleted_at: string | null;
    updater: UpdaterSummary | null;
}

interface PaginatedActivities {
    data: ActivityListItem[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLinkItem[];
}

interface ActivityFilters {
    search: string;
    category: string;
    status: string;
}

interface AdminActivitiesIndexProps {
    activities: PaginatedActivities;
    categories: string[];
    filters: ActivityFilters;
}

type ActionType = 'destroy' | 'restore' | 'force-destroy';

export default function AdminActivitiesIndex({
    activities,
    categories,
    filters,
}: AdminActivitiesIndexProps) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Dashboard Admin', href: adminDashboard() },
            { title: 'Kegiatan Desa', href: activitiesIndex() },
        ],
    });

    const [searchInput, setSearchInput] = useState(filters.search);
    const [pendingAction, setPendingAction] = useState<{
        type: ActionType;
        item: ActivityListItem;
    } | null>(null);
    const [isProcessing, setIsProcessing] = useState(false);

    useEffect(() => {
        setSearchInput(filters.search);
    }, [filters.search]);

    const applyFilters = (next: Partial<ActivityFilters>) => {
        const merged: ActivityFilters = {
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

        router.get(activitiesIndex.url(), query, {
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
        router.get(activitiesIndex.url(), {}, { preserveScroll: true });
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
            router.delete(activitiesDestroy.url(item.id), options);
        } else if (type === 'restore') {
            router.post(activitiesRestore.url(item.id), {}, options);
        } else {
            router.delete(activitiesForceDestroy.url(item.id), options);
        }
    };

    const renderPublicationBadge = (item: ActivityListItem) => {
        if (item.deleted_at !== null) {
            return (
                <Badge className="border-slate-300 bg-slate-100 text-slate-700">
                    <Archive className="h-3 w-3" />
                    Arsip Terhapus
                </Badge>
            );
        }

        if (item.publication_status === 'published') {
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

    const renderTimeStatusBadge = (item: ActivityListItem) => {
        if (item.time_status === 'akan_datang') {
            return (
                <Badge className="border-[#2750B4]/25 bg-[#EAF0FF] text-[#2750B4]">
                    <CalendarClock className="h-3 w-3" />
                    Akan Datang
                </Badge>
            );
        }

        return (
            <Badge className="border-slate-200 bg-slate-50 text-slate-600">
                <CalendarCheck2 className="h-3 w-3" />
                Telah Terlaksana
            </Badge>
        );
    };

    return (
        <>
            <Head title="Kegiatan Desa — Admin PepePort" />

            <div className="space-y-6">
                {/* Header Card */}
                <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div className="space-y-1.5">
                            <span className="inline-flex items-center gap-1.5 rounded-full bg-[#EAF0FF] px-3 py-1 text-[11px] font-semibold text-[#2750B4]">
                                <CalendarDays className="h-3.5 w-3.5" />
                                Konten Portal Desa
                            </span>
                            <h1 className="text-xl font-semibold tracking-tight text-[#0F1D3D] sm:text-2xl">
                                Kegiatan Desa
                            </h1>
                            <p className="max-w-2xl text-sm text-slate-600">
                                Kelola agenda kegiatan mendatang serta arsip
                                pelaksanaan program Desa Pepe. Hanya kegiatan
                                berstatus{' '}
                                <span className="font-semibold text-[#0F1D3D]">
                                    Dipublikasikan
                                </span>{' '}
                                yang tampil pada kalender dan daftar kegiatan
                                publik.
                            </p>
                        </div>

                        <Button
                            asChild
                            className="shrink-0 bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E3F91]"
                        >
                            <Link href={activitiesCreate()} prefetch>
                                <Plus className="h-4 w-4" />
                                Tambah Kegiatan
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
                                    placeholder="Cari judul atau lokasi kegiatan..."
                                    aria-label="Cari judul atau lokasi kegiatan"
                                    className="border-slate-200 bg-white pl-9 text-sm text-[#1B2434] focus-visible:border-[#2750B4] dark:bg-white"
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

                {/* Activity List */}
                <section className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xs">
                    {activities.data.length === 0 ? (
                        <div className="flex flex-col items-center justify-center px-6 py-16 text-center">
                            <div className="flex h-12 w-12 items-center justify-center rounded-xl bg-[#EAF0FF] text-[#2750B4]">
                                <CalendarDays className="h-6 w-6" />
                            </div>
                            <h2 className="mt-4 text-base font-semibold text-[#0F1D3D]">
                                Tidak ada kegiatan ditemukan
                            </h2>
                            <p className="mt-1 max-w-md text-xs text-slate-500 sm:text-sm">
                                {hasActiveFilter
                                    ? 'Coba ubah kata kunci pencarian atau pilih filter kategori dan status lainnya.'
                                    : 'Mulai tambahkan agenda atau dokumentasi kegiatan Desa Pepe pertama.'}
                            </p>
                            {hasActiveFilter ? (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={handleResetFilters}
                                    className="mt-5 border-slate-200 bg-white text-xs font-semibold text-[#0F1D3D] dark:bg-white"
                                >
                                    Reset Filter
                                </Button>
                            ) : (
                                <Button
                                    asChild
                                    size="sm"
                                    className="mt-5 bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E3F91]"
                                >
                                    <Link href={activitiesCreate()} prefetch>
                                        <Plus className="h-4 w-4" />
                                        Tambah Kegiatan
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
                                            <TableHead className="w-[31%] px-4 py-3.5 text-xs font-semibold text-[#0F1D3D]">
                                                Kegiatan
                                            </TableHead>
                                            <TableHead className="w-[12%] px-3 py-3.5 text-xs font-semibold text-[#0F1D3D]">
                                                Kategori
                                            </TableHead>
                                            <TableHead className="w-[21%] px-3 py-3.5 text-xs font-semibold text-[#0F1D3D]">
                                                Jadwal &amp; Lokasi
                                            </TableHead>
                                            <TableHead className="w-[16%] px-3 py-3.5 text-xs font-semibold text-[#0F1D3D]">
                                                Status
                                            </TableHead>
                                            <TableHead className="w-[20%] px-4 py-3.5 text-right text-xs font-semibold text-[#0F1D3D]">
                                                Aksi
                                            </TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {activities.data.map((item) => (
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
                                                <TableCell className="px-3 py-3.5 align-middle">
                                                    <div className="min-w-0 space-y-1 text-xs">
                                                        <p className="truncate font-semibold text-[#0F1D3D]">
                                                            {item.date_display ??
                                                                '-'}
                                                        </p>
                                                        <p className="truncate text-[11px] text-slate-500">
                                                            {item.time_display}
                                                        </p>
                                                        <p className="flex min-w-0 items-center gap-1 text-[11px] text-slate-500">
                                                            <MapPin className="h-3 w-3 shrink-0 text-[#2750B4]" />
                                                            <span className="truncate">
                                                                {item.location}
                                                            </span>
                                                        </p>
                                                    </div>
                                                </TableCell>
                                                <TableCell className="px-3 py-3.5 align-middle whitespace-nowrap">
                                                    <div className="flex flex-col items-start gap-1.5">
                                                        {renderPublicationBadge(
                                                            item,
                                                        )}
                                                        {item.deleted_at ===
                                                            null &&
                                                            renderTimeStatusBadge(
                                                                item,
                                                            )}
                                                    </div>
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
                                                                    className="h-8 border-slate-200 bg-white px-2.5 text-xs font-medium text-[#0F1D3D] hover:border-[#2750B4] hover:bg-[#EAF0FF]/50 hover:text-[#2750B4] dark:bg-white"
                                                                >
                                                                    <Link
                                                                        href={activitiesEdit(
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
                                                                    className="h-8 border-red-200 bg-white px-2.5 text-xs font-medium text-red-600 hover:bg-red-50 hover:text-red-700 dark:bg-white"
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
                                                                    className="h-8 border-slate-200 bg-white px-2 text-xs font-medium text-[#0F1D3D] dark:bg-white"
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
                                                                    className="h-8 border-red-200 bg-white px-2 text-xs font-medium text-red-600 hover:bg-red-50 hover:text-red-700 dark:bg-white"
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
                                {activities.data.map((item) => (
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
                                                    {renderPublicationBadge(
                                                        item,
                                                    )}
                                                    {item.deleted_at === null &&
                                                        renderTimeStatusBadge(
                                                            item,
                                                        )}
                                                </div>
                                                <h3 className="line-clamp-2 text-sm font-semibold text-[#0F1D3D]">
                                                    {item.title}
                                                </h3>
                                                <p className="text-[11px] text-slate-600">
                                                    {item.date_display} •{' '}
                                                    {item.time_display}
                                                </p>
                                                <p className="flex items-center gap-1 text-[11px] text-slate-500">
                                                    <MapPin className="h-3 w-3 shrink-0 text-[#2750B4]" />
                                                    <span className="truncate">
                                                        {item.location}
                                                    </span>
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
                                                        className="h-8 border-slate-200 bg-white px-3 text-xs font-medium text-[#0F1D3D] hover:bg-slate-50 dark:bg-white"
                                                    >
                                                        <Link
                                                            href={activitiesEdit(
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
                                                        className="h-8 border-red-200 bg-white px-3 text-xs font-medium text-red-600 hover:bg-red-50 dark:bg-white"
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
                                                        className="h-8 border-slate-200 bg-white px-3 text-xs font-medium text-[#0F1D3D] dark:bg-white"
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
                                                        className="h-8 border-red-200 bg-white px-3 text-xs font-medium text-red-600 hover:bg-red-50 dark:bg-white"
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

                            {activities.last_page > 1 && (
                                <div className="border-t border-slate-200 bg-[#F7F8FA]/60 px-5 py-4">
                                    <Pagination
                                        links={activities.links}
                                        from={activities.from}
                                        to={activities.to}
                                        total={activities.total}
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
                <DialogContent className="bg-white sm:max-w-md dark:bg-white">
                    <DialogHeader>
                        <DialogTitle className="text-[#0F1D3D]">
                            {pendingAction?.type === 'destroy' &&
                                'Hapus Kegiatan'}
                            {pendingAction?.type === 'restore' &&
                                'Pulihkan Kegiatan'}
                            {pendingAction?.type === 'force-destroy' &&
                                'Hapus Kegiatan Permanen'}
                        </DialogTitle>
                        <DialogDescription className="text-slate-600">
                            {pendingAction?.type === 'destroy' &&
                                `Kegiatan "${pendingAction.item.title}" akan dipindahkan ke arsip terhapus dan tidak lagi ditampilkan pada kalender maupun portal publik.`}
                            {pendingAction?.type === 'restore' &&
                                `Kegiatan "${pendingAction.item.title}" akan dipulihkan dengan status Draft sehingga dapat ditinjau ulang sebelum dipublikasikan.`}
                            {pendingAction?.type === 'force-destroy' &&
                                `Kegiatan "${pendingAction.item.title}" akan dihapus permanen dari database dan gambar yang tidak dipakai konten lain ikut dibersihkan.`}
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter className="gap-2 sm:gap-0">
                        <Button
                            type="button"
                            variant="outline"
                            disabled={isProcessing}
                            onClick={() => setPendingAction(null)}
                            className="border-slate-200 bg-white text-[#0F1D3D] dark:bg-white"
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
