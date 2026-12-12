import { Head, Link, router } from '@inertiajs/react';
import {
    Archive,
    Bot,
    CheckCircle2,
    Clock,
    Pencil,
    Plus,
    Power,
    PowerOff,
    RotateCcw,
    Search,
    ShieldCheck,
    ShieldOff,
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
    create as knowledgeCreate,
    destroy as knowledgeDestroy,
    edit as knowledgeEdit,
    index as knowledgeIndex,
    restore as knowledgeRestore,
    toggleActive as knowledgeToggleActive,
    unverify as knowledgeUnverify,
    verify as knowledgeVerify,
} from '@/routes/admin/knowledge';

interface VerifierSummary {
    id: number;
    name: string;
}

interface KnowledgeListItem {
    id: number;
    slug: string;
    title: string;
    category: string;
    reference_url: string | null;
    is_verified: boolean;
    is_active: boolean;
    source_type: string;
    verified_at: string | null;
    updated_at: string | null;
    deleted_at: string | null;
    verifier: VerifierSummary | null;
}

interface PaginatedKnowledges {
    data: KnowledgeListItem[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLinkItem[];
}

interface KnowledgeFilters {
    search: string;
    category: string;
    verification: string;
    status: string;
}

interface KnowledgeIndexProps {
    knowledges: PaginatedKnowledges;
    categories: string[];
    filters: KnowledgeFilters;
}

type ActionType =
    | 'verify'
    | 'unverify'
    | 'toggle-active'
    | 'destroy'
    | 'restore';

interface PendingAction {
    type: ActionType;
    item: KnowledgeListItem;
}

function formatDateTime(isoDate: string | null): string {
    if (!isoDate) {
        return 'Belum tercatat';
    }

    const parsed = new Date(isoDate);

    if (Number.isNaN(parsed.getTime())) {
        return 'Belum tercatat';
    }

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(parsed);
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
                title: 'Verifikasi Basis Pengetahuan',
                description: `Tandai "${item.title}" sebagai informasi terverifikasi resmi? Perubahan ini langsung memperbarui konteks resmi PepeBot.`,
                confirmLabel: 'Verifikasi Resmi',
                destructive: false,
            };
        case 'unverify':
            return {
                title: 'Batalkan Status Verifikasi',
                description: `Kembalikan "${item.title}" menjadi belum terverifikasi? PepeBot akan memperlakukan entri ini sebagai data draf/placeholder.`,
                confirmLabel: 'Batalkan Verifikasi',
                destructive: false,
            };
        case 'toggle-active':
            return item.is_active
                ? {
                      title: 'Nonaktifkan Basis Pengetahuan',
                      description: `Nonaktifkan "${item.title}"? Entri nonaktif tidak akan muncul dalam pencarian retrieval maupun konteks Gemini PepeBot.`,
                      confirmLabel: 'Nonaktifkan',
                      destructive: false,
                  }
                : {
                      title: 'Aktifkan Basis Pengetahuan',
                      description: `Aktifkan kembali "${item.title}" agar ikut digunakan dalam retrieval PepeBot?`,
                      confirmLabel: 'Aktifkan',
                      destructive: false,
                  };
        case 'destroy':
            return {
                title: 'Hapus ke Arsip (Soft Delete)',
                description: `Pindahkan "${item.title}" ke arsip terhapus? Entri akan dikeluarkan dari retrieval PepeBot dan masih dapat dipulihkan nanti.`,
                confirmLabel: 'Hapus ke Arsip',
                destructive: true,
            };
        case 'restore':
            return {
                title: 'Pulihkan Basis Pengetahuan',
                description: `Pulihkan "${item.title}" dari arsip terhapus? Jika statusnya aktif, entri akan kembali masuk ke indeks retrieval PepeBot.`,
                confirmLabel: 'Pulihkan',
                destructive: false,
            };
    }
}

export default function KnowledgeIndex({
    knowledges,
    categories,
    filters,
}: KnowledgeIndexProps) {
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
        filters.verification !== 'all' ||
        filters.status !== 'all';

    const visitWithFilters = (next: Partial<KnowledgeFilters>) => {
        clearDebounceTimer();

        const currentFilters = filtersRef.current;
        const merged: KnowledgeFilters = {
            search:
                next.search !== undefined
                    ? next.search
                    : searchInputRef.current,
            category: next.category ?? currentFilters.category,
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

        if (merged.verification !== 'all') {
            query.verification = merged.verification;
        }

        if (merged.status !== 'all') {
            query.status = merged.status;
        }

        router.get(
            knowledgeIndex.url({ query }),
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
            knowledgeIndex.url(),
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
                router.patch(knowledgeVerify.url(item.id), {}, options);
                break;
            case 'unverify':
                router.patch(knowledgeUnverify.url(item.id), {}, options);
                break;
            case 'toggle-active':
                router.patch(knowledgeToggleActive.url(item.id), {}, options);
                break;
            case 'destroy':
                router.delete(knowledgeDestroy.url(item.id), options);
                break;
            case 'restore':
                router.post(knowledgeRestore.url(item.id), {}, options);
                break;
        }
    };

    const dialogCopy = getActionDialogCopy(pendingAction);

    const renderVerificationBadge = (item: KnowledgeListItem) => {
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

    const renderStatusBadge = (item: KnowledgeListItem) => {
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

    const renderRowActions = (item: KnowledgeListItem) => {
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
                    <Link href={knowledgeEdit(item.id)} prefetch>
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
                        setPendingAction({ type: 'toggle-active', item })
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
            <Head title="Basis Pengetahuan PepeBot" />

            <div className="space-y-6">
                <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div className="space-y-1">
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="inline-flex items-center gap-1.5 rounded-full bg-[#EAF0FF] px-3 py-1 text-[11px] font-semibold text-[#2750B4]">
                                    <Bot className="h-3.5 w-3.5" />
                                    Basis Pengetahuan PepeBot
                                </span>
                                <span className="rounded-full bg-[#F7F8FA] px-2.5 py-1 text-[11px] font-medium text-slate-600">
                                    {knowledges.total} entri ditemukan
                                </span>
                            </div>
                            <h1 className="text-xl font-semibold tracking-tight text-[#1B2434] sm:text-2xl">
                                Manajemen Basis Pengetahuan
                            </h1>
                            <p className="max-w-2xl text-sm text-slate-600">
                                Kelola status verifikasi resmi, aktivasi
                                retrieval, dan arsip entri informasi desa yang
                                menjadi sumber konteks PepeBot.
                            </p>
                        </div>

                        <Button
                            asChild
                            className="h-10 shrink-0 bg-[#2750B4] px-4 text-xs font-semibold text-white hover:bg-[#1E4094]"
                        >
                            <Link href={knowledgeCreate()} prefetch>
                                <Plus className="h-4 w-4" />
                                Tambah Knowledge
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
                                placeholder="Cari judul, slug, kategori, atau kata kunci..."
                                aria-label="Cari basis pengetahuan"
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
                                    aria-label="Filter kategori"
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
                                    aria-label="Filter status verifikasi"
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
                                    aria-label="Filter status aktif"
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
                                Filter aktif diterapkan pada daftar basis
                                pengetahuan.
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
                    {knowledges.data.length === 0 ? (
                        <div className="flex flex-col items-center justify-center px-6 py-14 text-center">
                            <div className="flex h-12 w-12 items-center justify-center rounded-full bg-[#EAF0FF] text-[#2750B4]">
                                <Bot className="h-5 w-5" />
                            </div>
                            <h2 className="mt-4 text-sm font-semibold text-[#1B2434]">
                                {hasActiveFilters
                                    ? 'Tidak ada basis pengetahuan yang cocok'
                                    : 'Belum ada data basis pengetahuan'}
                            </h2>
                            <p className="mt-1 max-w-md text-xs leading-relaxed text-slate-500">
                                {hasActiveFilters
                                    ? 'Coba ubah kata kunci pencarian atau reset filter untuk melihat entri lain.'
                                    : 'Tambahkan entri pengetahuan desa pertama untuk melengkapi jawaban resmi PepeBot.'}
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
                                        <Link href={knowledgeCreate()} prefetch>
                                            <Plus className="h-3.5 w-3.5" />
                                            Tambah Knowledge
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
                                            <TableHead className="px-5 py-3 text-xs font-semibold text-slate-600">
                                                Judul &amp; Rujukan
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
                                            <TableHead className="px-4 py-3 text-xs font-semibold text-slate-600">
                                                Diperbarui
                                            </TableHead>
                                            <TableHead className="px-5 py-3 text-right text-xs font-semibold text-slate-600">
                                                Aksi
                                            </TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {knowledges.data.map((item) => (
                                            <TableRow
                                                key={item.id}
                                                className="border-slate-100 hover:bg-[#F7F8FA]/60"
                                            >
                                                <TableCell className="max-w-[200px] px-4 py-4 whitespace-normal">
                                                    <p className="text-sm font-medium break-words text-[#1B2434]">
                                                        {item.title}
                                                    </p>
                                                    {item.reference_url && (
                                                        <p className="mt-0.5 truncate text-[11px] text-slate-500">
                                                            {item.reference_url}
                                                        </p>
                                                    )}
                                                </TableCell>
                                                <TableCell className="max-w-[120px] px-3 py-4 text-xs whitespace-normal text-slate-700">
                                                    {item.category}
                                                </TableCell>
                                                <TableCell className="max-w-[140px] px-3 py-4 whitespace-normal">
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
                                                <TableCell className="max-w-[115px] px-3 py-4 text-xs whitespace-normal text-slate-500">
                                                    {formatDateTime(
                                                        item.updated_at,
                                                    )}
                                                </TableCell>
                                                <TableCell className="max-w-[220px] px-3 py-4 text-right whitespace-normal">
                                                    {renderRowActions(item)}
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>

                            <div className="divide-y divide-slate-100 md:hidden">
                                {knowledges.data.map((item) => (
                                    <div
                                        key={item.id}
                                        className="space-y-3 p-4"
                                    >
                                        <div className="flex items-start justify-between gap-2">
                                            <div className="min-w-0 flex-1 space-y-1">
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
                                            <span className="text-[11px] text-slate-500">
                                                {formatDateTime(
                                                    item.updated_at,
                                                )}
                                            </span>
                                        </div>

                                        <div className="flex flex-wrap items-center justify-end gap-1.5 pt-1">
                                            {renderRowActions(item)}
                                        </div>
                                    </div>
                                ))}
                            </div>

                            <Pagination
                                links={knowledges.links}
                                from={knowledges.from}
                                to={knowledges.to}
                                total={knowledges.total}
                                itemLabel="entri pengetahuan"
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

KnowledgeIndex.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard Admin',
            href: adminDashboard(),
        },
        {
            title: 'Basis Pengetahuan PepeBot',
            href: knowledgeIndex(),
        },
    ],
};
