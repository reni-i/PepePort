import { Head, Link, router } from '@inertiajs/react';
import {
    Archive,
    CheckCircle2,
    ClipboardList,
    Clock,
    Pencil,
    Plus,
    Power,
    PowerOff,
    RotateCcw,
    Search,
    ShieldCheck,
    ShieldOff,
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
    create as servicesCreate,
    destroy as servicesDestroy,
    edit as servicesEdit,
    index as servicesIndex,
    restore as servicesRestore,
    toggleStatus as servicesToggleStatus,
    unverify as servicesUnverify,
    verify as servicesVerify,
} from '@/routes/admin/services';

interface VerifierSummary {
    id: number;
    name: string;
}

interface ServiceListItem {
    id: number;
    title: string;
    slug: string;
    category: string;
    service_channel?: string;
    sub_services_count?: number;
    is_featured: boolean;
    sort_order: number;
    is_active: boolean;
    is_verified: boolean;
    verified_at: string | null;
    updated_at: string | null;
    deleted_at: string | null;
    verifier: VerifierSummary | null;
}

interface PaginatedServices {
    data: ServiceListItem[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLinkItem[];
}

interface ServiceFilters {
    search: string;
    category: string;
    channel?: string;
    verification: string;
    status: string;
}

interface ChannelOption {
    value: string;
    label: string;
}

interface ServicesIndexProps {
    services: PaginatedServices;
    categories: string[];
    channels?: ChannelOption[];
    filters: ServiceFilters;
}

type ActionType =
    | 'verify'
    | 'unverify'
    | 'toggle-status'
    | 'destroy'
    | 'restore';

interface PendingAction {
    type: ActionType;
    item: ServiceListItem;
}

function getActionDialogCopy(action: PendingAction | null): {
    title: string;
    description: string;
    confirmLabel: string;
    destructive: boolean;
} {
    if (!action) {
        return {
            title: '',
            description: '',
            confirmLabel: 'Lanjutkan',
            destructive: false,
        };
    }

    const { type, item } = action;

    switch (type) {
        case 'verify':
            return {
                title: 'Verifikasi Layanan Desa',
                description: `Tandai "${item.title}" sebagai layanan resmi terverifikasi? Jika berstatus aktif, layanan ini siap ditampilkan pada katalog resmi.`,
                confirmLabel: 'Verifikasi Resmi',
                destructive: false,
            };
        case 'unverify':
            return {
                title: 'Batalkan Verifikasi Layanan',
                description: `Kembalikan "${item.title}" menjadi belum terverifikasi? Layanan tidak akan tampil sebagai informasi resmi.`,
                confirmLabel: 'Batalkan Verifikasi',
                destructive: false,
            };
        case 'toggle-status':
            return item.is_active
                ? {
                      title: 'Nonaktifkan Layanan Desa',
                      description: `Nonaktifkan "${item.title}"? Layanan nonaktif disembunyikan dari halaman katalog publik.`,
                      confirmLabel: 'Nonaktifkan',
                      destructive: false,
                  }
                : {
                      title: 'Aktifkan Layanan Desa',
                      description: `Aktifkan kembali "${item.title}" agar siap ditampilkan bila telah terverifikasi resmi?`,
                      confirmLabel: 'Aktifkan',
                      destructive: false,
                  };
        case 'destroy':
            return {
                title: 'Hapus Layanan ke Arsip',
                description: `Pindahkan "${item.title}" ke arsip terhapus? Layanan dapat dipulihkan kembali kapan saja.`,
                confirmLabel: 'Hapus ke Arsip',
                destructive: true,
            };
        case 'restore':
            return {
                title: 'Pulihkan Layanan Desa',
                description: `Pulihkan "${item.title}" dari arsip terhapus? Status aktif dan verifikasi sebelumnya akan dipertahankan.`,
                confirmLabel: 'Pulihkan',
                destructive: false,
            };
    }
}

export default function ServicesIndex({
    services,
    categories,
    filters,
}: ServicesIndexProps) {
    const [searchInput, setSearchInput] = useState(filters.search);
    const [pendingAction, setPendingAction] = useState<PendingAction | null>(
        null,
    );
    const [isProcessing, setIsProcessing] = useState(false);

    const debounceTimerRef = useRef<ReturnType<typeof setTimeout> | null>(null);
    const searchInputRef = useRef(searchInput);
    searchInputRef.current = searchInput;

    const filtersRef = useRef(filters);

    const clearDebounceTimer = () => {
        if (debounceTimerRef.current !== null) {
            clearTimeout(debounceTimerRef.current);
            debounceTimerRef.current = null;
        }
    };

    useEffect(() => {
        setSearchInput(filters.search);
    }, [filters.search]);

    useEffect(() => {
        filtersRef.current = filters;
    }, [filters]);

    useEffect(() => {
        return () => {
            clearDebounceTimer();
        };
    }, []);

    const hasActiveFilters =
        filters.search.trim() !== '' ||
        filters.category !== 'all' ||
        (filters.channel ?? 'all') !== 'all' ||
        filters.verification !== 'all' ||
        filters.status !== 'all';

    const visitWithFilters = (next: Partial<ServiceFilters>) => {
        clearDebounceTimer();

        const currentFilters = filtersRef.current;
        const merged: ServiceFilters = {
            search:
                next.search !== undefined
                    ? next.search
                    : searchInputRef.current,
            category: next.category ?? currentFilters.category,
            channel: next.channel ?? currentFilters.channel ?? 'all',
            verification: next.verification ?? currentFilters.verification,
            status: next.status ?? currentFilters.status,
        };

        filtersRef.current = merged;

        const query: Record<string, string> = {};

        if (merged.search.trim() !== '') {
            query.search = merged.search.trim();
        }

        if (merged.category !== 'all') {
            query.category = merged.category;
        }

        if (merged.channel && merged.channel !== 'all') {
            query.channel = merged.channel;
        }

        if (merged.verification !== 'all') {
            query.verification = merged.verification;
        }

        if (merged.status !== 'all') {
            query.status = merged.status;
        }

        router.get(
            servicesIndex.url({ query }),
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const handleSearchInputChange = (value: string) => {
        setSearchInput(value);
        searchInputRef.current = value;
        clearDebounceTimer();

        debounceTimerRef.current = setTimeout(() => {
            visitWithFilters({ search: value });
        }, 350);
    };

    const handleSearchSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        visitWithFilters({ search: searchInputRef.current });
    };

    const handleResetFilters = () => {
        clearDebounceTimer();
        setSearchInput('');
        searchInputRef.current = '';
        filtersRef.current = {
            search: '',
            category: 'all',
            verification: 'all',
            status: 'all',
        };
        router.get(
            servicesIndex.url(),
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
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

        switch (type) {
            case 'verify':
                router.patch(servicesVerify.url(item.id), {}, options);
                break;
            case 'unverify':
                router.patch(servicesUnverify.url(item.id), {}, options);
                break;
            case 'toggle-status':
                router.patch(servicesToggleStatus.url(item.id), {}, options);
                break;
            case 'destroy':
                router.delete(servicesDestroy.url(item.id), options);
                break;
            case 'restore':
                router.post(servicesRestore.url(item.id), {}, options);
                break;
        }
    };

    const dialogCopy = getActionDialogCopy(pendingAction);

    const renderVerificationBadge = (item: ServiceListItem) => {
        if (item.is_verified) {
            return (
                <div className="space-y-0.5">
                    <Badge className="border-emerald-200 bg-emerald-50 text-emerald-700">
                        <CheckCircle2 className="h-3 w-3" />
                        Terverifikasi
                    </Badge>
                    {item.verifier && (
                        <p className="text-[11px] text-slate-500">
                            oleh {item.verifier.name}
                        </p>
                    )}
                </div>
            );
        }

        return (
            <Badge className="border-amber-200 bg-amber-50 text-amber-700">
                <Clock className="h-3 w-3" />
                Belum Terverifikasi
            </Badge>
        );
    };

    const renderStatusBadge = (item: ServiceListItem) => {
        if (item.deleted_at !== null) {
            return (
                <Badge className="border-rose-200 bg-rose-50 text-rose-700">
                    <Archive className="h-3 w-3" />
                    Terhapus
                </Badge>
            );
        }

        if (item.is_active) {
            return (
                <Badge className="border-[#2750B4]/20 bg-[#EAF0FF] text-[#2750B4]">
                    Aktif
                </Badge>
            );
        }

        return (
            <Badge className="border-slate-200 bg-slate-100 text-slate-600">
                Nonaktif
            </Badge>
        );
    };

    const renderRowActions = (item: ServiceListItem) => {
        if (item.deleted_at !== null) {
            return (
                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    disabled={isProcessing}
                    onClick={() => setPendingAction({ type: 'restore', item })}
                    className="h-8 border-slate-200 text-xs font-medium text-[#2750B4] hover:border-[#2750B4]/40 hover:bg-[#EAF0FF]/60 hover:text-[#2750B4]"
                >
                    <RotateCcw className="h-3.5 w-3.5" />
                    Pulihkan
                </Button>
            );
        }

        return (
            <div className="flex flex-wrap items-center justify-end gap-1.5">
                <Button
                    asChild
                    size="sm"
                    variant="outline"
                    className="h-8 border-slate-200 text-xs font-medium text-[#2750B4] hover:border-[#2750B4]/40 hover:bg-[#EAF0FF]/60 hover:text-[#2750B4]"
                >
                    <Link href={servicesEdit(item.id)} prefetch>
                        <Pencil className="h-3.5 w-3.5" />
                        Edit
                    </Link>
                </Button>

                {item.is_verified ? (
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        disabled={isProcessing}
                        onClick={() =>
                            setPendingAction({ type: 'unverify', item })
                        }
                        className="h-8 border-amber-200 bg-amber-50/50 text-xs font-medium text-amber-800 hover:bg-amber-100/70"
                    >
                        <ShieldOff className="h-3.5 w-3.5" />
                        Batalkan Verifikasi
                    </Button>
                ) : (
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        disabled={isProcessing}
                        onClick={() =>
                            setPendingAction({ type: 'verify', item })
                        }
                        className="h-8 border-emerald-200 bg-emerald-50/60 text-xs font-medium text-emerald-700 hover:bg-emerald-100/70"
                    >
                        <ShieldCheck className="h-3.5 w-3.5" />
                        Verifikasi
                    </Button>
                )}

                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    disabled={isProcessing}
                    onClick={() =>
                        setPendingAction({ type: 'toggle-status', item })
                    }
                    className="h-8 border-slate-200 text-xs font-medium text-[#1B2434] hover:bg-slate-100"
                >
                    {item.is_active ? (
                        <>
                            <PowerOff className="h-3.5 w-3.5 text-slate-500" />
                            Nonaktifkan
                        </>
                    ) : (
                        <>
                            <Power className="h-3.5 w-3.5 text-[#2750B4]" />
                            Aktifkan
                        </>
                    )}
                </Button>

                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    disabled={isProcessing}
                    onClick={() => setPendingAction({ type: 'destroy', item })}
                    className="h-8 border-rose-200 text-xs font-medium text-rose-700 hover:bg-rose-50 hover:text-rose-800"
                >
                    <Trash2 className="h-3.5 w-3.5" />
                    Hapus
                </Button>
            </div>
        );
    };

    return (
        <>
            <Head title="Manajemen Layanan Desa" />

            <div className="space-y-6">
                <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div className="space-y-1">
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="inline-flex items-center gap-1.5 rounded-full bg-[#EAF0FF] px-3 py-1 text-[11px] font-semibold text-[#2750B4]">
                                    <ClipboardList className="h-3.5 w-3.5" />
                                    Katalog Layanan Desa
                                </span>
                                <span className="rounded-full bg-[#F7F8FA] px-2.5 py-1 text-[11px] font-medium text-slate-600">
                                    {services.total} layanan ditemukan
                                </span>
                            </div>
                            <h1 className="text-xl font-semibold tracking-tight text-[#1B2434] sm:text-2xl">
                                Manajemen Layanan Desa
                            </h1>
                            <p className="max-w-2xl text-sm text-slate-600">
                                Kelola daftar layanan administrasi, persyaratan,
                                prosedur pelayanan, layanan unggulan, dan status
                                verifikasi resmi.
                            </p>
                        </div>

                        <Button
                            asChild
                            className="h-10 shrink-0 bg-[#2750B4] px-4 text-xs font-semibold text-white hover:bg-[#1E4094]"
                        >
                            <Link href={servicesCreate()} prefetch>
                                <Plus className="h-4 w-4" />
                                Tambah Layanan
                            </Link>
                        </Button>
                    </div>
                </section>

                <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-12">
                        <form
                            onSubmit={handleSearchSubmit}
                            className="relative sm:col-span-2 lg:col-span-4"
                        >
                            <Search className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <Input
                                type="search"
                                value={searchInput}
                                onChange={(e) =>
                                    handleSearchInputChange(e.target.value)
                                }
                                placeholder="Cari judul, deskripsi singkat, atau slug..."
                                aria-label="Cari layanan desa"
                                className="h-9 border-slate-200 bg-[#F7F8FA] pl-9 text-xs text-[#1B2434] placeholder:text-slate-400 focus-visible:bg-white"
                            />
                        </form>

                        <div className="lg:col-span-3">
                            <Select
                                value={filters.category}
                                onValueChange={(value) =>
                                    visitWithFilters({ category: value })
                                }
                            >
                                <SelectTrigger
                                    aria-label="Filter kategori layanan"
                                    className="h-9 w-full border-slate-200 bg-white text-xs text-[#1B2434]"
                                >
                                    <SelectValue placeholder="Semua Kategori" />
                                </SelectTrigger>
                                <SelectContent>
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

                        <div className="lg:col-span-3">
                            <Select
                                value={filters.verification}
                                onValueChange={(value) =>
                                    visitWithFilters({ verification: value })
                                }
                            >
                                <SelectTrigger
                                    aria-label="Filter status verifikasi layanan"
                                    className="h-9 w-full border-slate-200 bg-white text-xs text-[#1B2434]"
                                >
                                    <SelectValue placeholder="Semua Verifikasi" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">
                                        Semua Verifikasi
                                    </SelectItem>
                                    <SelectItem value="verified">
                                        Terverifikasi
                                    </SelectItem>
                                    <SelectItem value="unverified">
                                        Belum Terverifikasi
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="sm:col-span-2 lg:col-span-2">
                            <Select
                                value={filters.status}
                                onValueChange={(value) =>
                                    visitWithFilters({ status: value })
                                }
                            >
                                <SelectTrigger
                                    aria-label="Filter status aktif dan arsip"
                                    className="h-9 w-full border-slate-200 bg-white text-xs text-[#1B2434]"
                                >
                                    <SelectValue placeholder="Semua Status" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">
                                        Semua Status
                                    </SelectItem>
                                    <SelectItem value="active">
                                        Aktif
                                    </SelectItem>
                                    <SelectItem value="inactive">
                                        Nonaktif
                                    </SelectItem>
                                    <SelectItem value="trashed">
                                        Terhapus
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                    </div>

                    {hasActiveFilters && (
                        <div className="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3">
                            <p className="text-xs text-slate-500">
                                Filter aktif diterapkan pada daftar layanan
                                desa.
                            </p>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onClick={handleResetFilters}
                                className="h-7 px-2.5 text-xs font-medium text-[#2750B4] hover:bg-[#EAF0FF]/60 hover:text-[#2750B4]"
                            >
                                <X className="h-3.5 w-3.5" />
                                Reset Filter
                            </Button>
                        </div>
                    )}
                </section>

                <section className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xs">
                    {services.data.length === 0 ? (
                        <div className="flex flex-col items-center justify-center px-6 py-14 text-center">
                            <div className="flex h-12 w-12 items-center justify-center rounded-full bg-[#EAF0FF] text-[#2750B4]">
                                <ClipboardList className="h-5 w-5" />
                            </div>
                            <h2 className="mt-4 text-sm font-semibold text-[#1B2434]">
                                {hasActiveFilters
                                    ? 'Tidak ada layanan yang cocok'
                                    : 'Belum ada data layanan desa'}
                            </h2>
                            <p className="mt-1 max-w-md text-xs leading-relaxed text-slate-500">
                                {hasActiveFilters
                                    ? 'Coba ubah kata kunci pencarian atau reset filter untuk melihat layanan lain.'
                                    : 'Tambahkan informasi layanan pertama agar dapat dikelola dan diverifikasi oleh admin desa.'}
                            </p>
                            <div className="mt-5">
                                {hasActiveFilters ? (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={handleResetFilters}
                                        className="border-slate-200 text-xs font-medium text-[#1B2434]"
                                    >
                                        <X className="h-3.5 w-3.5" />
                                        Reset Pencarian &amp; Filter
                                    </Button>
                                ) : (
                                    <Button
                                        asChild
                                        size="sm"
                                        className="bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E4094]"
                                    >
                                        <Link href={servicesCreate()} prefetch>
                                            <Plus className="h-3.5 w-3.5" />
                                            Tambah Layanan
                                        </Link>
                                    </Button>
                                )}
                            </div>
                        </div>
                    ) : (
                        <>
                            <div className="hidden md:block">
                                <Table>
                                    <TableHeader className="bg-[#F7F8FA]">
                                        <TableRow className="border-slate-200 hover:bg-[#F7F8FA]">
                                            <TableHead className="px-4 py-3 text-xs font-semibold text-slate-600">
                                                Urut
                                            </TableHead>
                                            <TableHead className="px-4 py-3 text-xs font-semibold text-slate-600">
                                                Layanan
                                            </TableHead>
                                            <TableHead className="px-4 py-3 text-xs font-semibold text-slate-600">
                                                Kategori
                                            </TableHead>
                                            <TableHead className="px-4 py-3 text-xs font-semibold text-slate-600">
                                                Slug
                                            </TableHead>
                                            <TableHead className="px-4 py-3 text-xs font-semibold text-slate-600">
                                                Verifikasi
                                            </TableHead>
                                            <TableHead className="px-4 py-3 text-xs font-semibold text-slate-600">
                                                Status
                                            </TableHead>
                                            <TableHead className="px-5 py-3 text-right text-xs font-semibold text-slate-600">
                                                Aksi
                                            </TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {services.data.map((item) => (
                                            <TableRow
                                                key={item.id}
                                                className="border-slate-100 hover:bg-[#F7F8FA]/60"
                                            >
                                                <TableCell className="px-4 py-4 font-mono text-xs font-semibold text-slate-500">
                                                    {item.sort_order}
                                                </TableCell>
                                                <TableCell className="max-w-xs px-4 py-4 whitespace-normal">
                                                    <div className="space-y-1">
                                                        <p className="text-sm font-medium break-words text-[#1B2434]">
                                                            {item.title}
                                                        </p>
                                                        <div className="flex flex-wrap items-center gap-1.5">
                                                            <Badge className="border-slate-200 bg-slate-100 text-[10px] text-slate-700">
                                                                {item.service_channel ===
                                                                'plavon'
                                                                    ? 'PLAVON'
                                                                    : 'Kantor Desa'}
                                                            </Badge>
                                                            {(item.sub_services_count ??
                                                                0) > 0 && (
                                                                <Badge className="border-[#2750B4]/20 bg-[#EAF0FF] text-[10px] text-[#2750B4]">
                                                                    {
                                                                        item.sub_services_count
                                                                    }{' '}
                                                                    sub-layanan
                                                                </Badge>
                                                            )}
                                                            {item.is_featured && (
                                                                <Badge className="border-indigo-200 bg-indigo-50 text-[10px] text-indigo-700">
                                                                    <Star className="h-3 w-3" />
                                                                    Unggulan
                                                                </Badge>
                                                            )}
                                                        </div>
                                                    </div>
                                                </TableCell>
                                                <TableCell className="max-w-[150px] px-3 py-4 text-xs whitespace-normal text-slate-700">
                                                    {item.category}
                                                </TableCell>
                                                <TableCell className="max-w-[170px] px-3 py-4 whitespace-normal">
                                                    <code className="inline-block max-w-full rounded bg-slate-100 px-2 py-0.5 font-mono text-[11px] break-words text-slate-700">
                                                        {item.slug}
                                                    </code>
                                                </TableCell>
                                                <TableCell className="px-3 py-4 whitespace-normal">
                                                    {renderVerificationBadge(
                                                        item,
                                                    )}
                                                </TableCell>
                                                <TableCell className="px-3 py-4">
                                                    {renderStatusBadge(item)}
                                                </TableCell>
                                                <TableCell className="max-w-[230px] px-4 py-4 text-right whitespace-normal">
                                                    {renderRowActions(item)}
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>

                            <div className="divide-y divide-slate-100 md:hidden">
                                {services.data.map((item) => (
                                    <div
                                        key={item.id}
                                        className="space-y-3 p-4"
                                    >
                                        <div className="flex items-start justify-between gap-2">
                                            <div className="min-w-0 flex-1 space-y-1">
                                                <div className="flex flex-wrap items-center gap-1.5">
                                                    <span className="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-slate-600">
                                                        #{item.sort_order}
                                                    </span>
                                                    <Badge className="border-slate-200 bg-slate-100 text-[10px] text-slate-700">
                                                        {item.service_channel ===
                                                        'plavon'
                                                            ? 'PLAVON'
                                                            : 'Kantor Desa'}
                                                    </Badge>
                                                    {(item.sub_services_count ??
                                                        0) > 0 && (
                                                        <Badge className="border-[#2750B4]/20 bg-[#EAF0FF] text-[10px] text-[#2750B4]">
                                                            {
                                                                item.sub_services_count
                                                            }{' '}
                                                            sub-layanan
                                                        </Badge>
                                                    )}
                                                    {item.is_featured && (
                                                        <Badge className="border-indigo-200 bg-indigo-50 text-[10px] text-indigo-700">
                                                            <Star className="h-3 w-3" />
                                                            Unggulan
                                                        </Badge>
                                                    )}
                                                </div>
                                                <p className="text-sm font-semibold break-words text-[#1B2434]">
                                                    {item.title}
                                                </p>
                                                <p className="flex flex-wrap items-center gap-1.5 text-xs text-slate-500">
                                                    <span>{item.category}</span>
                                                    <span aria-hidden="true">
                                                        •
                                                    </span>
                                                    <code className="inline-block max-w-full rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] break-all text-slate-700">
                                                        {item.slug}
                                                    </code>
                                                </p>
                                            </div>
                                            <div className="shrink-0">
                                                {renderStatusBadge(item)}
                                            </div>
                                        </div>

                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            {renderVerificationBadge(item)}
                                        </div>

                                        <div className="flex flex-wrap items-center justify-end gap-1.5 pt-1">
                                            {renderRowActions(item)}
                                        </div>
                                    </div>
                                ))}
                            </div>

                            <Pagination
                                links={services.links}
                                from={services.from}
                                to={services.to}
                                total={services.total}
                                itemLabel="layanan"
                            />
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
                <DialogContent className="border-slate-200 bg-white font-['Poppins',sans-serif] sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle className="text-base font-semibold text-[#1B2434]">
                            {dialogCopy.title}
                        </DialogTitle>
                        <DialogDescription className="text-xs leading-relaxed text-slate-600">
                            {dialogCopy.description}
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter className="gap-2 sm:justify-end">
                        <Button
                            type="button"
                            variant="outline"
                            disabled={isProcessing}
                            onClick={() => setPendingAction(null)}
                            className="border-slate-200 text-xs font-medium text-[#1B2434]"
                        >
                            Batal
                        </Button>
                        <Button
                            type="button"
                            disabled={isProcessing}
                            variant={
                                dialogCopy.destructive
                                    ? 'destructive'
                                    : 'default'
                            }
                            onClick={handleConfirmAction}
                            className={
                                dialogCopy.destructive
                                    ? 'text-xs font-semibold'
                                    : 'bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E4094]'
                            }
                        >
                            {isProcessing
                                ? 'Memproses...'
                                : dialogCopy.confirmLabel}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

ServicesIndex.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard Admin',
            href: adminDashboard(),
        },
        {
            title: 'Layanan Desa',
            href: servicesIndex(),
        },
    ],
};
