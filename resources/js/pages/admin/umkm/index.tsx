import { Head, Link, router } from '@inertiajs/react';
import {
    Archive,
    Eye,
    ImageIcon,
    Pencil,
    Plus,
    Power,
    PowerOff,
    RotateCcw,
    Search,
    Star,
    Store,
    Trash2,
    X,
} from 'lucide-react';
import { useState, type FormEvent } from 'react';
import {
    Pagination,
    type PaginationLinkItem,
} from '@/components/admin/pagination';
import {
    discoverySourceLabel,
    UmkmActiveBadge,
    UmkmAreaBadge,
    UmkmContactPrivacyBadge,
    UmkmVerificationBadge,
    type UmkmListItem,
    type UmkmOption,
} from '@/components/admin/umkm-status-badge';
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
import { getUmkmCategoryPhoto } from '@/data/umkm-visuals';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    create as umkmCreate,
    destroy as umkmDestroy,
    edit as umkmEdit,
    index as umkmIndex,
    restore as umkmRestore,
    show as umkmShow,
    toggleActive as umkmToggleActive,
} from '@/routes/admin/umkm';

interface PaginatedUmkms {
    data: UmkmListItem[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLinkItem[];
}

interface UmkmFilters {
    search: string;
    category: string;
    verification_status: string;
    active_status: string;
    area_verified: string;
}

interface AdminUmkmIndexProps {
    umkms: PaginatedUmkms;
    categories: string[];
    verificationStatuses: UmkmOption[];
    filters: UmkmFilters;
}

type PendingAction =
    | { type: 'toggle-active'; item: UmkmListItem }
    | { type: 'destroy'; item: UmkmListItem }
    | { type: 'restore'; item: UmkmListItem };

export default function AdminUmkmIndex({
    umkms,
    categories,
    verificationStatuses,
    filters,
}: AdminUmkmIndexProps) {
    const [searchInput, setSearchInput] = useState(filters.search);
    const [pendingAction, setPendingAction] = useState<PendingAction | null>(
        null,
    );
    const [isProcessing, setIsProcessing] = useState(false);

    const hasActiveFilters =
        filters.search !== '' ||
        filters.category !== 'all' ||
        filters.verification_status !== 'all' ||
        filters.active_status !== 'all' ||
        filters.area_verified !== 'all';

    const visitWithFilters = (next: Partial<UmkmFilters>) => {
        const merged: UmkmFilters = {
            ...filters,
            ...next,
        };

        const query = Object.fromEntries(
            Object.entries({
                search:
                    merged.search.trim() !== '' ? merged.search.trim() : null,
                category: merged.category !== 'all' ? merged.category : null,
                verification_status:
                    merged.verification_status !== 'all'
                        ? merged.verification_status
                        : null,
                active_status:
                    merged.active_status !== 'all'
                        ? merged.active_status
                        : null,
                area_verified:
                    merged.area_verified !== 'all'
                        ? merged.area_verified
                        : null,
            }).filter(([, value]) => value !== null),
        );

        router.get(umkmIndex.url(), query, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handleSearchSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        visitWithFilters({ search: searchInput });
    };

    const handleResetFilters = () => {
        setSearchInput('');
        router.get(umkmIndex.url());
    };

    const handleConfirmAction = () => {
        if (!pendingAction || isProcessing) {
            return;
        }

        const { type, item } = pendingAction;
        const options = {
            preserveScroll: true,
            onStart: () => setIsProcessing(true),
            onSuccess: () => setPendingAction(null),
            onFinish: () => setIsProcessing(false),
        };

        if (type === 'toggle-active') {
            router.patch(umkmToggleActive.url(item.id), {}, options);
        } else if (type === 'destroy') {
            router.delete(umkmDestroy.url(item.id), options);
        } else {
            router.post(umkmRestore.url(item.id), {}, options);
        }
    };

    return (
        <>
            <Head title="Kelola UMKM Desa" />

            <div className="space-y-6">
                {/* Header */}
                <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div className="space-y-1.5">
                            <span className="inline-flex items-center gap-1.5 rounded-full bg-[#EAF0FF] px-3 py-1 text-[11px] font-semibold text-[#2750B4]">
                                <Store className="h-3.5 w-3.5" />
                                Basis Data Internal &amp; Verifikasi UMKM
                            </span>
                            <h1 className="text-xl font-semibold tracking-tight text-[#1B2434] sm:text-2xl">
                                Kelola UMKM Desa Pepe
                            </h1>
                            <p className="max-w-2xl text-sm text-slate-600">
                                Catat kandidat, konfirmasi batas wilayah Desa
                                Pepe, kelola izin kontak publik, serta sahkan
                                UMKM terverifikasi secara terkontrol.
                            </p>
                        </div>

                        <Button
                            asChild
                            size="sm"
                            className="shrink-0 bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E4094]"
                        >
                            <Link href={umkmCreate()} prefetch>
                                <Plus className="h-3.5 w-3.5" />
                                Tambah UMKM
                            </Link>
                        </Button>
                    </div>
                </section>

                {/* Filter Bar */}
                <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                    <form
                        onSubmit={handleSearchSubmit}
                        className="grid gap-3 sm:grid-cols-2 xl:grid-cols-12"
                    >
                        <div className="relative sm:col-span-2 xl:col-span-4">
                            <Search className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <Input
                                value={searchInput}
                                onChange={(e) => setSearchInput(e.target.value)}
                                placeholder="Cari nama usaha atau alamat..."
                                aria-label="Cari UMKM"
                                className="border-slate-200 bg-white pl-9 text-sm text-[#1B2434] dark:bg-white"
                            />
                        </div>

                        <div className="xl:col-span-2">
                            <Select
                                value={filters.category}
                                onValueChange={(value) =>
                                    visitWithFilters({ category: value })
                                }
                            >
                                <SelectTrigger className="w-full border-slate-200 bg-white text-xs text-[#0F1D3D] dark:bg-white">
                                    <SelectValue placeholder="Kategori" />
                                </SelectTrigger>
                                <SelectContent className="bg-white text-[#0F1D3D]">
                                    <SelectItem value="all">
                                        Semua Kategori
                                    </SelectItem>
                                    {categories.map((cat) => (
                                        <SelectItem key={cat} value={cat}>
                                            {cat}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="xl:col-span-2">
                            <Select
                                value={filters.verification_status}
                                onValueChange={(value) =>
                                    visitWithFilters({
                                        verification_status: value,
                                    })
                                }
                            >
                                <SelectTrigger className="w-full border-slate-200 bg-white text-xs text-[#0F1D3D] dark:bg-white">
                                    <SelectValue placeholder="Status Verifikasi" />
                                </SelectTrigger>
                                <SelectContent className="bg-white text-[#0F1D3D]">
                                    <SelectItem value="all">
                                        Semua Verifikasi
                                    </SelectItem>
                                    {verificationStatuses.map((status) => (
                                        <SelectItem
                                            key={status.value}
                                            value={status.value}
                                        >
                                            {status.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="xl:col-span-2">
                            <Select
                                value={filters.active_status}
                                onValueChange={(value) =>
                                    visitWithFilters({ active_status: value })
                                }
                            >
                                <SelectTrigger className="w-full border-slate-200 bg-white text-xs text-[#0F1D3D] dark:bg-white">
                                    <SelectValue placeholder="Status Aktif" />
                                </SelectTrigger>
                                <SelectContent className="bg-white text-[#0F1D3D]">
                                    <SelectItem value="all">
                                        Aktif &amp; Nonaktif
                                    </SelectItem>
                                    <SelectItem value="active">
                                        Aktif
                                    </SelectItem>
                                    <SelectItem value="inactive">
                                        Nonaktif
                                    </SelectItem>
                                    <SelectItem value="trashed">
                                        Arsip Terhapus
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="xl:col-span-2">
                            <Select
                                value={filters.area_verified}
                                onValueChange={(value) =>
                                    visitWithFilters({ area_verified: value })
                                }
                            >
                                <SelectTrigger className="w-full border-slate-200 bg-white text-xs text-[#0F1D3D] dark:bg-white">
                                    <SelectValue placeholder="Lokasi Desa" />
                                </SelectTrigger>
                                <SelectContent className="bg-white text-[#0F1D3D]">
                                    <SelectItem value="all">
                                        Semua Lokasi
                                    </SelectItem>
                                    <SelectItem value="verified">
                                        Wilayah Desa Pepe
                                    </SelectItem>
                                    <SelectItem value="unverified">
                                        Lokasi Belum Pasti
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="flex flex-wrap items-center gap-2 sm:col-span-2 xl:col-span-12">
                            <Button
                                type="submit"
                                size="sm"
                                className="h-8 bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E4094]"
                            >
                                Cari
                            </Button>

                            {hasActiveFilters && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={handleResetFilters}
                                    className="h-8 border-slate-200 bg-white text-xs text-slate-600 dark:bg-white"
                                >
                                    <X className="h-3.5 w-3.5" />
                                    Reset Filter
                                </Button>
                            )}

                            <span className="ml-auto text-xs text-slate-500">
                                {umkms.total} entri ditemukan
                            </span>
                        </div>
                    </form>
                </section>

                {/* Data Table / Empty State */}
                <section className="rounded-xl border border-slate-200 bg-white shadow-2xs">
                    {umkms.data.length === 0 ? (
                        <div className="flex flex-col items-center justify-center px-6 py-14 text-center">
                            <div className="flex h-12 w-12 items-center justify-center rounded-xl bg-[#EAF0FF] text-[#2750B4]">
                                <Archive className="h-6 w-6" />
                            </div>
                            <h2 className="mt-4 text-base font-semibold text-[#1B2434]">
                                {hasActiveFilters
                                    ? 'Tidak Ada UMKM yang Cocok'
                                    : 'Belum Ada Data UMKM di Database'}
                            </h2>
                            <p className="mt-1.5 max-w-md text-xs leading-relaxed text-slate-500">
                                {hasActiveFilters
                                    ? 'Coba ubah kata kunci pencarian atau reset filter untuk melihat data lainnya.'
                                    : 'Kandidat hasil riset tidak dimasukkan otomatis. Tambahkan data secara bertahap atau mulai dengan entri UMKM terkonfirmasi.'}
                            </p>
                            {!hasActiveFilters && (
                                <Button
                                    asChild
                                    size="sm"
                                    className="mt-5 bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E4094]"
                                >
                                    <Link href={umkmCreate()}>
                                        <Plus className="h-3.5 w-3.5" />
                                        Tambah UMKM Pertama
                                    </Link>
                                </Button>
                            )}
                        </div>
                    ) : (
                        <>
                            {/* Desktop Table */}
                            <div className="hidden lg:block">
                                <Table className="w-full table-fixed">
                                    <TableHeader className="bg-[#F7F8FA]">
                                        <TableRow className="border-slate-200 hover:bg-[#F7F8FA]">
                                            <TableHead className="w-[30%] px-4 py-3 text-xs font-semibold text-slate-600">
                                                UMKM &amp; Alamat
                                            </TableHead>
                                            <TableHead className="w-[13%] px-3 py-3 text-xs font-semibold text-slate-600">
                                                Kategori
                                            </TableHead>
                                            <TableHead className="w-[18%] px-3 py-3 text-xs font-semibold text-slate-600">
                                                Verifikasi &amp; Kelengkapan
                                            </TableHead>
                                            <TableHead className="w-[17%] px-3 py-3 text-xs font-semibold text-slate-600">
                                                Publikasi &amp; Kontak
                                            </TableHead>
                                            <TableHead className="w-[22%] px-4 py-3 text-right text-xs font-semibold text-slate-600">
                                                Aksi
                                            </TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {umkms.data.map((item) => {
                                            const categoryPhoto =
                                                getUmkmCategoryPhoto(item.slug);
                                            const thumbSrc =
                                                item.image_url ??
                                                categoryPhoto?.image ??
                                                null;
                                            const isThumbIllustration =
                                                item.image_url
                                                    ? Boolean(
                                                          item.is_image_illustration,
                                                      )
                                                    : categoryPhoto !== null;

                                            return (
                                                <TableRow
                                                    key={item.id}
                                                    className="border-slate-100 hover:bg-[#F7F8FA]/60"
                                                >
                                                    <TableCell className="px-4 py-3.5 align-middle">
                                                        <div className="flex min-w-0 items-start gap-3">
                                                            {thumbSrc ? (
                                                                <div className="relative h-12 w-16 shrink-0 overflow-hidden rounded-lg border border-slate-200 bg-slate-100">
                                                                    <img
                                                                        src={
                                                                            thumbSrc
                                                                        }
                                                                        alt={
                                                                            item.name
                                                                        }
                                                                        className="h-full w-full object-cover"
                                                                    />
                                                                    {isThumbIllustration && (
                                                                        <span className="absolute inset-x-0 bottom-0 bg-slate-900/75 py-0.5 text-center text-[8px] font-medium text-white">
                                                                            Ilustrasi
                                                                        </span>
                                                                    )}
                                                                </div>
                                                            ) : (
                                                                <div className="flex h-12 w-16 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-[#F7F8FA] text-slate-400">
                                                                    <ImageIcon className="h-4.5 w-4.5" />
                                                                </div>
                                                            )}

                                                            <div className="min-w-0 flex-1">
                                                                <div className="flex items-center gap-1.5">
                                                                    <Link
                                                                        href={umkmShow(
                                                                            item.id,
                                                                        )}
                                                                        className="truncate text-sm font-semibold text-[#1B2434] hover:text-[#2750B4]"
                                                                    >
                                                                        {
                                                                            item.name
                                                                        }
                                                                    </Link>
                                                                    {item.is_featured && (
                                                                        <span className="inline-flex shrink-0 items-center gap-0.5 rounded bg-[#EAF0FF] px-1.5 py-0.5 text-[10px] font-semibold text-[#2750B4]">
                                                                            <Star className="h-2.5 w-2.5 fill-current" />
                                                                            Unggulan
                                                                        </span>
                                                                    )}
                                                                </div>
                                                                {item.short_description && (
                                                                    <p className="mt-0.5 truncate text-xs text-slate-600">
                                                                        {
                                                                            item.short_description
                                                                        }
                                                                    </p>
                                                                )}
                                                                <p className="mt-0.5 truncate text-[11px] text-slate-500">
                                                                    {item.address ??
                                                                        'Alamat belum tercatat'}
                                                                </p>
                                                                <p className="mt-0.5 truncate text-[10px] text-slate-400">
                                                                    Sumber:{' '}
                                                                    {discoverySourceLabel(
                                                                        item.discovery_source,
                                                                    )}
                                                                </p>
                                                            </div>
                                                        </div>
                                                    </TableCell>
                                                    <TableCell className="px-3 py-3.5 align-middle text-xs font-medium whitespace-normal text-slate-700">
                                                        {item.category}
                                                    </TableCell>
                                                    <TableCell className="px-3 py-3.5 align-middle">
                                                        <div className="flex flex-col items-start gap-1.5">
                                                            <UmkmVerificationBadge
                                                                status={
                                                                    item.verification_status
                                                                }
                                                                label={
                                                                    item.verification_label
                                                                }
                                                            />
                                                            <UmkmAreaBadge
                                                                verified={
                                                                    item.village_area_verified
                                                                }
                                                            />
                                                            <Badge
                                                                className={
                                                                    item.has_complete_data
                                                                        ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                                                        : 'border-slate-200 bg-slate-50 text-slate-600'
                                                                }
                                                            >
                                                                {item.has_complete_data
                                                                    ? 'Data Lengkap'
                                                                    : 'Perlu Dilengkapi'}
                                                            </Badge>
                                                        </div>
                                                    </TableCell>
                                                    <TableCell className="px-3 py-3.5 align-middle">
                                                        <div className="flex flex-col items-start gap-1.5">
                                                            <UmkmActiveBadge
                                                                isActive={
                                                                    item.is_active
                                                                }
                                                                deletedAt={
                                                                    item.deleted_at
                                                                }
                                                            />
                                                            <UmkmContactPrivacyBadge
                                                                isPublic={
                                                                    item.is_contact_public
                                                                }
                                                            />
                                                        </div>
                                                    </TableCell>
                                                    <TableCell className="px-4 py-3.5 text-right align-middle">
                                                        {item.deleted_at !==
                                                        null ? (
                                                            <Button
                                                                type="button"
                                                                size="sm"
                                                                variant="outline"
                                                                onClick={() =>
                                                                    setPendingAction(
                                                                        {
                                                                            type: 'restore',
                                                                            item,
                                                                        },
                                                                    )
                                                                }
                                                                className="h-8 border-slate-200 bg-white text-xs text-[#2750B4] dark:bg-white"
                                                            >
                                                                <RotateCcw className="h-3.5 w-3.5" />
                                                                Pulihkan
                                                            </Button>
                                                        ) : (
                                                            <div className="inline-flex items-center justify-end gap-1">
                                                                <Button
                                                                    asChild
                                                                    size="sm"
                                                                    variant="outline"
                                                                    className="h-8 w-8 border-slate-200 bg-white p-0 text-xs text-[#1B2434] dark:bg-white"
                                                                    title="Detail"
                                                                >
                                                                    <Link
                                                                        href={umkmShow(
                                                                            item.id,
                                                                        )}
                                                                        aria-label={`Detail ${item.name}`}
                                                                    >
                                                                        <Eye className="h-3.5 w-3.5" />
                                                                    </Link>
                                                                </Button>
                                                                <Button
                                                                    asChild
                                                                    size="sm"
                                                                    variant="outline"
                                                                    className="h-8 border-slate-200 bg-white px-2.5 text-xs text-[#2750B4] dark:bg-white"
                                                                >
                                                                    <Link
                                                                        href={umkmEdit(
                                                                            item.id,
                                                                        )}
                                                                    >
                                                                        <Pencil className="h-3.5 w-3.5" />
                                                                        Edit
                                                                    </Link>
                                                                </Button>
                                                                <Button
                                                                    type="button"
                                                                    size="sm"
                                                                    variant="outline"
                                                                    onClick={() =>
                                                                        setPendingAction(
                                                                            {
                                                                                type: 'toggle-active',
                                                                                item,
                                                                            },
                                                                        )
                                                                    }
                                                                    className="h-8 w-8 border-slate-200 bg-white p-0 text-xs text-slate-700 dark:bg-white"
                                                                    title={
                                                                        item.is_active
                                                                            ? 'Nonaktifkan'
                                                                            : 'Aktifkan'
                                                                    }
                                                                >
                                                                    {item.is_active ? (
                                                                        <PowerOff className="h-3.5 w-3.5 text-amber-600" />
                                                                    ) : (
                                                                        <Power className="h-3.5 w-3.5 text-emerald-600" />
                                                                    )}
                                                                </Button>
                                                                <Button
                                                                    type="button"
                                                                    size="sm"
                                                                    variant="outline"
                                                                    onClick={() =>
                                                                        setPendingAction(
                                                                            {
                                                                                type: 'destroy',
                                                                                item,
                                                                            },
                                                                        )
                                                                    }
                                                                    className="h-8 w-8 border-rose-200 bg-white p-0 text-xs text-rose-700 hover:bg-rose-50 dark:bg-white"
                                                                    title="Hapus"
                                                                >
                                                                    <Trash2 className="h-3.5 w-3.5" />
                                                                </Button>
                                                            </div>
                                                        )}
                                                    </TableCell>
                                                </TableRow>
                                            );
                                        })}
                                    </TableBody>
                                </Table>
                            </div>

                            {/* Mobile Cards */}
                            <div className="divide-y divide-slate-100 lg:hidden">
                                {umkms.data.map((item) => {
                                    const categoryPhoto = getUmkmCategoryPhoto(
                                        item.slug,
                                    );
                                    const thumbSrc =
                                        item.image_url ??
                                        categoryPhoto?.image ??
                                        null;
                                    const isThumbIllustration = item.image_url
                                        ? Boolean(item.is_image_illustration)
                                        : categoryPhoto !== null;

                                    return (
                                        <div
                                            key={item.id}
                                            className="space-y-3 p-4"
                                        >
                                            <div className="flex items-start gap-3">
                                                {thumbSrc ? (
                                                    <div className="relative h-14 w-20 shrink-0 overflow-hidden rounded-lg border border-slate-200 bg-slate-100">
                                                        <img
                                                            src={thumbSrc}
                                                            alt={item.name}
                                                            className="h-full w-full object-cover"
                                                        />
                                                        {isThumbIllustration && (
                                                            <span className="absolute inset-x-0 bottom-0 bg-slate-900/75 py-0.5 text-center text-[8px] font-medium text-white">
                                                                Ilustrasi
                                                            </span>
                                                        )}
                                                    </div>
                                                ) : (
                                                    <div className="flex h-14 w-20 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-[#F7F8FA] text-slate-400">
                                                        <ImageIcon className="h-5 w-5" />
                                                    </div>
                                                )}

                                                <div className="min-w-0 flex-1">
                                                    <div className="flex items-start justify-between gap-2">
                                                        <Link
                                                            href={umkmShow(
                                                                item.id,
                                                            )}
                                                            className="line-clamp-2 text-sm font-semibold text-[#1B2434] hover:text-[#2750B4]"
                                                        >
                                                            {item.name}
                                                        </Link>
                                                        <UmkmActiveBadge
                                                            isActive={
                                                                item.is_active
                                                            }
                                                            deletedAt={
                                                                item.deleted_at
                                                            }
                                                        />
                                                    </div>
                                                    <p className="mt-0.5 text-xs text-slate-500">
                                                        {item.category} •{' '}
                                                        {item.address ??
                                                            'Alamat belum tercatat'}
                                                    </p>
                                                </div>
                                            </div>

                                            <div className="flex flex-wrap gap-1.5">
                                                <UmkmVerificationBadge
                                                    status={
                                                        item.verification_status
                                                    }
                                                    label={
                                                        item.verification_label
                                                    }
                                                />
                                                <UmkmAreaBadge
                                                    verified={
                                                        item.village_area_verified
                                                    }
                                                />
                                                <UmkmContactPrivacyBadge
                                                    isPublic={
                                                        item.is_contact_public
                                                    }
                                                />
                                            </div>

                                            <div className="flex flex-wrap gap-2">
                                                {item.deleted_at !== null ? (
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() =>
                                                            setPendingAction({
                                                                type: 'restore',
                                                                item,
                                                            })
                                                        }
                                                        className="h-8 border-slate-200 bg-white text-xs text-[#2750B4] dark:bg-white"
                                                    >
                                                        <RotateCcw className="h-3.5 w-3.5" />
                                                        Pulihkan
                                                    </Button>
                                                ) : (
                                                    <>
                                                        <Button
                                                            asChild
                                                            size="sm"
                                                            variant="outline"
                                                            className="h-8 border-slate-200 bg-white text-xs text-[#1B2434] dark:bg-white"
                                                        >
                                                            <Link
                                                                href={umkmShow(
                                                                    item.id,
                                                                )}
                                                            >
                                                                Detail
                                                            </Link>
                                                        </Button>
                                                        <Button
                                                            asChild
                                                            size="sm"
                                                            variant="outline"
                                                            className="h-8 border-slate-200 bg-white text-xs text-[#2750B4] dark:bg-white"
                                                        >
                                                            <Link
                                                                href={umkmEdit(
                                                                    item.id,
                                                                )}
                                                            >
                                                                Edit
                                                            </Link>
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            size="sm"
                                                            variant="outline"
                                                            onClick={() =>
                                                                setPendingAction(
                                                                    {
                                                                        type: 'destroy',
                                                                        item,
                                                                    },
                                                                )
                                                            }
                                                            className="h-8 border-rose-200 bg-white text-xs text-rose-700 dark:bg-white"
                                                        >
                                                            Hapus
                                                        </Button>
                                                    </>
                                                )}
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>

                            {umkms.last_page > 1 && (
                                <div className="border-t border-slate-100 px-5 py-4">
                                    <Pagination
                                        links={umkms.links}
                                        from={umkms.from}
                                        to={umkms.to}
                                        total={umkms.total}
                                    />
                                </div>
                            )}
                        </>
                    )}
                </section>
            </div>

            <Dialog
                open={pendingAction !== null}
                onOpenChange={(open) => {
                    if (!open && !isProcessing) {
                        setPendingAction(null);
                    }
                }}
            >
                <DialogContent className="border-slate-200 bg-white font-['Poppins',sans-serif] sm:max-w-md dark:bg-white">
                    <DialogHeader>
                        <DialogTitle className="text-base font-semibold text-[#1B2434]">
                            {pendingAction?.type === 'destroy'
                                ? 'Hapus Data UMKM'
                                : pendingAction?.type === 'restore'
                                  ? 'Pulihkan Data UMKM'
                                  : 'Ubah Status Aktif UMKM'}
                        </DialogTitle>
                        <DialogDescription className="text-xs leading-relaxed text-slate-600">
                            {pendingAction?.type === 'destroy'
                                ? `Pindahkan "${pendingAction.item.name}" ke arsip terhapus (soft delete)? Data tidak dihapus permanen dan masih dapat dipulihkan.`
                                : pendingAction?.type === 'restore'
                                  ? `Pulihkan "${pendingAction.item.name}" dari arsip terhapus?`
                                  : `Ubah status aktif "${pendingAction?.item.name}"?`}
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter className="gap-2 sm:justify-end">
                        <Button
                            type="button"
                            variant="outline"
                            disabled={isProcessing}
                            onClick={() => setPendingAction(null)}
                            className="border-slate-200 bg-white text-xs text-[#0F1D3D] dark:bg-white"
                        >
                            Batal
                        </Button>
                        <Button
                            type="button"
                            disabled={isProcessing}
                            variant={
                                pendingAction?.type === 'destroy'
                                    ? 'destructive'
                                    : 'default'
                            }
                            onClick={handleConfirmAction}
                            className={
                                pendingAction?.type === 'destroy'
                                    ? 'text-xs font-semibold'
                                    : 'bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E4094]'
                            }
                        >
                            {isProcessing ? 'Memproses...' : 'Lanjutkan'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

AdminUmkmIndex.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard Admin',
            href: adminDashboard(),
        },
        {
            title: 'Kelola UMKM',
            href: umkmIndex(),
        },
    ],
};
