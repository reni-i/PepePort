import { Head, Link, router } from '@inertiajs/react';
import {
    Archive,
    ArrowRight,
    ClipboardList,
    FileText,
    Loader2,
    RotateCcw,
    Search,
    X,
} from 'lucide-react';
import { useEffect, useRef, useState, type FormEvent } from 'react';
import { Pagination } from '@/components/admin/pagination';
import {
    formatSubmissionDateTime,
    SubmissionStatusBadge,
} from '@/components/resident/submission-status-badge';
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
    index as submissionsIndex,
    restore as submissionsRestore,
    show as submissionsShow,
} from '@/routes/admin/submissions';
import type {
    AdminArchiveOption,
    AdminSubmissionFilters,
    AdminSubmissionListItem,
    PaginatedAdminSubmissions,
    SubmissionStatusOption,
} from '@/types';

interface AdminSubmissionsIndexProps {
    submissions: PaginatedAdminSubmissions;
    filters: AdminSubmissionFilters;
    statusOptions: SubmissionStatusOption[];
    archiveOptions: AdminArchiveOption[];
}

export default function AdminSubmissionsIndex({
    submissions,
    filters,
    statusOptions,
    archiveOptions,
}: AdminSubmissionsIndexProps) {
    const [searchInput, setSearchInput] = useState(filters.search);
    const [isLoading, setIsLoading] = useState(false);
    const [restoreTarget, setRestoreTarget] =
        useState<AdminSubmissionListItem | null>(null);
    const [isRestoring, setIsRestoring] = useState(false);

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
        filters.status !== 'all' ||
        filters.archive !== 'active' ||
        filters.date_from !== '' ||
        filters.date_to !== '';

    const visitWithFilters = (next: Partial<AdminSubmissionFilters>) => {
        clearDebounceTimer();

        const current = filtersRef.current;
        const merged: AdminSubmissionFilters = {
            search:
                next.search !== undefined
                    ? next.search
                    : searchInputRef.current,
            status: next.status ?? current.status,
            archive: next.archive ?? current.archive,
            date_from: next.date_from ?? current.date_from,
            date_to: next.date_to ?? current.date_to,
        };

        filtersRef.current = merged;

        const query: Record<string, string> = {};

        if (merged.search.trim() !== '') {
            query.search = merged.search.trim();
        }

        if (merged.status !== 'all') {
            query.status = merged.status;
        }

        if (merged.archive !== 'active') {
            query.archive = merged.archive;
        }

        if (merged.date_from !== '') {
            query.date_from = merged.date_from;
        }

        if (merged.date_to !== '') {
            query.date_to = merged.date_to;
        }

        router.get(
            submissionsIndex.url({ query }),
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onStart: () => setIsLoading(true),
                onFinish: () => setIsLoading(false),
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
            status: 'all',
            archive: 'active',
            date_from: '',
            date_to: '',
        };

        router.get(
            submissionsIndex.url(),
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onStart: () => setIsLoading(true),
                onFinish: () => setIsLoading(false),
            },
        );
    };

    const handleConfirmRestore = () => {
        if (!restoreTarget || isRestoring) {
            return;
        }

        router.post(
            submissionsRestore.url(restoreTarget.id),
            {},
            {
                preserveScroll: true,
                onStart: () => setIsRestoring(true),
                onSuccess: () => setRestoreTarget(null),
                onFinish: () => setIsRestoring(false),
            },
        );
    };

    const items = submissions.data;

    return (
        <>
            <Head title="Review Pengajuan Warga" />

            <div className="space-y-6">
                {/* Header */}
                <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div className="space-y-1">
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="inline-flex items-center gap-1.5 rounded-full bg-[#EAF0FF] px-3 py-1 text-[11px] font-semibold text-[#2750B4]">
                                    <ClipboardList className="h-3.5 w-3.5" />
                                    Pelayanan Warga
                                </span>
                                <span className="rounded-full bg-[#F7F8FA] px-2.5 py-1 text-[11px] font-medium text-slate-600">
                                    {submissions.total} pengajuan ditemukan
                                </span>
                                {isLoading && (
                                    <Loader2 className="h-3.5 w-3.5 animate-spin text-[#2750B4]" />
                                )}
                            </div>
                            <h1 className="text-xl font-semibold tracking-tight text-[#0F1D3D] sm:text-2xl">
                                Daftar Pengajuan Layanan Warga
                            </h1>
                            <p className="max-w-2xl text-xs leading-relaxed text-slate-600 sm:text-sm">
                                Periksa permohonan warga, verifikasi berkas
                                persyaratan privat, kirim instruksi perbaikan,
                                dan tetapkan keputusan layanan sesuai alur
                                resmi.
                            </p>
                        </div>
                    </div>
                </section>

                {/* Filter & Pencarian */}
                <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                    <form
                        onSubmit={handleSearchSubmit}
                        className="grid grid-cols-1 gap-3 md:grid-cols-12"
                    >
                        <div className="relative md:col-span-4">
                            <Search className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <Input
                                type="search"
                                value={searchInput}
                                onChange={(e) =>
                                    handleSearchInputChange(e.target.value)
                                }
                                placeholder="Cari nomor PPG, pemohon, atau layanan..."
                                className="h-9 pl-9 text-xs"
                                aria-label="Cari pengajuan"
                            />
                        </div>

                        <div className="md:col-span-2">
                            <Select
                                value={filters.status}
                                onValueChange={(value) =>
                                    visitWithFilters({ status: value })
                                }
                            >
                                <SelectTrigger className="h-9 text-xs">
                                    <SelectValue placeholder="Status Pengajuan" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">
                                        Semua Status
                                    </SelectItem>
                                    {statusOptions.map((opt) => (
                                        <SelectItem
                                            key={opt.value}
                                            value={opt.value}
                                        >
                                            {opt.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="md:col-span-2">
                            <Select
                                value={filters.archive}
                                onValueChange={(value) =>
                                    visitWithFilters({ archive: value })
                                }
                            >
                                <SelectTrigger className="h-9 text-xs">
                                    <SelectValue placeholder="Arsip" />
                                </SelectTrigger>
                                <SelectContent>
                                    {archiveOptions.map((opt) => (
                                        <SelectItem
                                            key={opt.value}
                                            value={opt.value}
                                        >
                                            {opt.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="md:col-span-2">
                            <Input
                                type="date"
                                value={filters.date_from}
                                onChange={(e) =>
                                    visitWithFilters({
                                        date_from: e.target.value,
                                    })
                                }
                                aria-label="Dari tanggal pengajuan"
                                className="h-9 text-xs"
                            />
                        </div>

                        <div className="flex gap-2 md:col-span-2">
                            <Input
                                type="date"
                                value={filters.date_to}
                                onChange={(e) =>
                                    visitWithFilters({
                                        date_to: e.target.value,
                                    })
                                }
                                aria-label="Sampai tanggal pengajuan"
                                className="h-9 text-xs"
                            />
                            {hasActiveFilters && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="icon"
                                    onClick={handleResetFilters}
                                    title="Reset filter"
                                    aria-label="Reset filter"
                                    className="h-9 w-9 shrink-0 border-slate-200 text-slate-600"
                                >
                                    <X className="h-4 w-4" />
                                </Button>
                            )}
                        </div>
                    </form>
                </section>

                {/* Daftar Tabel / Mobile Cards */}
                <section className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xs">
                    {items.length === 0 ? (
                        <div className="flex flex-col items-center justify-center px-6 py-12 text-center">
                            <div className="flex h-12 w-12 items-center justify-center rounded-full bg-[#EAF0FF] text-[#2750B4]">
                                <FileText className="h-6 w-6" />
                            </div>
                            <h2 className="mt-4 text-base font-bold text-[#0F1D3D]">
                                Tidak Ada Pengajuan Ditemukan
                            </h2>
                            <p className="mt-1.5 max-w-md text-xs leading-relaxed text-slate-600">
                                {hasActiveFilters
                                    ? 'Belum ada data pengajuan warga yang sesuai dengan pencarian atau filter yang dipilih.'
                                    : 'Belum ada pengajuan layanan warga yang masuk ke sistem.'}
                            </p>
                            {hasActiveFilters && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={handleResetFilters}
                                    className="mt-4 text-xs font-semibold text-[#2750B4]"
                                >
                                    Tampilkan Semua Pengajuan
                                </Button>
                            )}
                        </div>
                    ) : (
                        <>
                            {/* Tabel Desktop */}
                            <div className="hidden overflow-x-auto md:block">
                                <Table>
                                    <TableHeader className="bg-[#F7F8FA]">
                                        <TableRow className="border-slate-200">
                                            <TableHead className="px-5 py-3 text-[11px] font-semibold text-slate-600 uppercase">
                                                No. Pengajuan
                                            </TableHead>
                                            <TableHead className="px-5 py-3 text-[11px] font-semibold text-slate-600 uppercase">
                                                Pemohon &amp; Layanan
                                            </TableHead>
                                            <TableHead className="px-5 py-3 text-[11px] font-semibold text-slate-600 uppercase">
                                                Tanggal Masuk
                                            </TableHead>
                                            <TableHead className="px-5 py-3 text-[11px] font-semibold text-slate-600 uppercase">
                                                Status
                                            </TableHead>
                                            <TableHead className="px-5 py-3 text-center text-[11px] font-semibold text-slate-600 uppercase">
                                                Dokumen
                                            </TableHead>
                                            <TableHead className="px-5 py-3 text-right text-[11px] font-semibold text-slate-600 uppercase">
                                                Aksi
                                            </TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody className="divide-y divide-slate-200 text-xs">
                                        {items.map((item) => {
                                            const isTrashed =
                                                item.deleted_at !== null;

                                            return (
                                                <TableRow
                                                    key={item.id}
                                                    className="hover:bg-[#F7F8FA]/70"
                                                >
                                                    <TableCell className="px-5 py-4 font-mono text-xs font-semibold text-[#0F1D3D]">
                                                        {item.submission_number}
                                                    </TableCell>

                                                    <TableCell className="px-5 py-4">
                                                        <p className="font-semibold text-[#1B2434]">
                                                            {
                                                                item.applicant_name
                                                            }
                                                        </p>
                                                        <p className="mt-0.5 text-slate-600">
                                                            {
                                                                item.service_title_snapshot
                                                            }
                                                        </p>
                                                        <p className="text-[11px] text-slate-400">
                                                            {
                                                                item.service_category_snapshot
                                                            }
                                                        </p>
                                                    </TableCell>

                                                    <TableCell className="px-5 py-4 whitespace-nowrap text-slate-600">
                                                        {formatSubmissionDateTime(
                                                            item.submitted_at,
                                                        )}
                                                    </TableCell>

                                                    <TableCell className="px-5 py-4">
                                                        <div className="flex flex-col items-start gap-1">
                                                            <SubmissionStatusBadge
                                                                status={
                                                                    item.status
                                                                }
                                                                label={
                                                                    item.status_label
                                                                }
                                                            />
                                                            {isTrashed && (
                                                                <Badge className="border-rose-200 bg-rose-50 text-[10px] font-semibold text-rose-700">
                                                                    <Archive className="h-3 w-3" />
                                                                    Arsip
                                                                    Terhapus
                                                                </Badge>
                                                            )}
                                                            {item.reviewer && (
                                                                <span className="text-[11px] text-slate-500">
                                                                    Pemeriksa:{' '}
                                                                    {
                                                                        item
                                                                            .reviewer
                                                                            .name
                                                                    }
                                                                </span>
                                                            )}
                                                        </div>
                                                    </TableCell>

                                                    <TableCell className="px-5 py-4 text-center">
                                                        <span className="inline-flex items-center gap-1 rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700">
                                                            <FileText className="h-3 w-3 text-slate-500" />
                                                            {
                                                                item.documents_count
                                                            }{' '}
                                                            berkas
                                                        </span>
                                                    </TableCell>

                                                    <TableCell className="px-5 py-4 text-right">
                                                        {isTrashed ? (
                                                            <Button
                                                                type="button"
                                                                size="sm"
                                                                variant="outline"
                                                                disabled={
                                                                    isRestoring
                                                                }
                                                                onClick={() =>
                                                                    setRestoreTarget(
                                                                        item,
                                                                    )
                                                                }
                                                                className="h-8 border-slate-200 bg-white text-xs font-semibold text-[#2750B4] hover:border-[#2750B4] hover:bg-[#EAF0FF]"
                                                            >
                                                                <RotateCcw className="h-3.5 w-3.5" />
                                                                Pulihkan
                                                            </Button>
                                                        ) : (
                                                            <Button
                                                                asChild
                                                                size="sm"
                                                                variant="outline"
                                                                className="h-8 border-slate-200 bg-white text-xs font-semibold text-[#2750B4] hover:border-[#2750B4] hover:bg-[#EAF0FF]"
                                                            >
                                                                <Link
                                                                    href={submissionsShow(
                                                                        item.id,
                                                                    )}
                                                                    prefetch
                                                                >
                                                                    Buka Detail
                                                                    <ArrowRight className="h-3.5 w-3.5" />
                                                                </Link>
                                                            </Button>
                                                        )}
                                                    </TableCell>
                                                </TableRow>
                                            );
                                        })}
                                    </TableBody>
                                </Table>
                            </div>

                            {/* Kartu Daftar Mobile */}
                            <ul className="divide-y divide-slate-200 md:hidden">
                                {items.map((item) => {
                                    const isTrashed = item.deleted_at !== null;

                                    return (
                                        <li
                                            key={item.id}
                                            className="space-y-3 p-4"
                                        >
                                            <div className="flex flex-wrap items-center justify-between gap-2">
                                                <span className="font-mono text-xs font-bold text-[#0F1D3D]">
                                                    {item.submission_number}
                                                </span>
                                                <div className="flex flex-wrap items-center gap-1.5">
                                                    <SubmissionStatusBadge
                                                        status={item.status}
                                                        label={
                                                            item.status_label
                                                        }
                                                    />
                                                    {isTrashed && (
                                                        <Badge className="border-rose-200 bg-rose-50 text-[10px] font-semibold text-rose-700">
                                                            <Archive className="h-3 w-3" />
                                                            Arsip
                                                        </Badge>
                                                    )}
                                                </div>
                                            </div>

                                            <div>
                                                <p className="text-sm font-bold text-[#1B2434]">
                                                    {item.applicant_name}
                                                </p>
                                                <p className="mt-0.5 text-xs text-slate-600">
                                                    {
                                                        item.service_title_snapshot
                                                    }
                                                </p>
                                            </div>

                                            <div className="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                                                <span>
                                                    {formatSubmissionDateTime(
                                                        item.submitted_at,
                                                    )}
                                                </span>
                                                <span>
                                                    {item.documents_count}{' '}
                                                    dokumen
                                                </span>
                                            </div>

                                            {isTrashed ? (
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    disabled={isRestoring}
                                                    onClick={() =>
                                                        setRestoreTarget(item)
                                                    }
                                                    className="w-full border-slate-200 bg-white text-xs font-semibold text-[#2750B4] hover:bg-[#EAF0FF]"
                                                >
                                                    <RotateCcw className="h-3.5 w-3.5" />
                                                    Pulihkan dari Arsip
                                                </Button>
                                            ) : (
                                                <Button
                                                    asChild
                                                    size="sm"
                                                    variant="outline"
                                                    className="w-full border-[#2750B4]/35 bg-white text-xs font-semibold text-[#2750B4] hover:bg-[#EAF0FF]"
                                                >
                                                    <Link
                                                        href={submissionsShow(
                                                            item.id,
                                                        )}
                                                        prefetch
                                                    >
                                                        Buka Detail &amp; Review
                                                        <ArrowRight className="h-3.5 w-3.5" />
                                                    </Link>
                                                </Button>
                                            )}
                                        </li>
                                    );
                                })}
                            </ul>

                            <Pagination
                                links={submissions.links}
                                from={submissions.from}
                                to={submissions.to}
                                total={submissions.total}
                                itemLabel="pengajuan"
                            />
                        </>
                    )}
                </section>
            </div>

            {/* Dialog Konfirmasi Pulihkan dari Arsip */}
            <Dialog
                open={restoreTarget !== null}
                onOpenChange={(open) => {
                    if (!open && !isRestoring) {
                        setRestoreTarget(null);
                    }
                }}
            >
                <DialogContent className="border-slate-200 bg-white font-['Poppins',sans-serif] sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2 text-base font-bold text-[#0F1D3D]">
                            <RotateCcw className="h-5 w-5 text-[#2750B4]" />
                            Pulihkan Pengajuan dari Arsip
                        </DialogTitle>
                        <DialogDescription className="text-xs leading-relaxed text-slate-600">
                            Pulihkan pengajuan{' '}
                            <span className="font-mono font-bold text-[#0F1D3D]">
                                {restoreTarget?.submission_number}
                            </span>{' '}
                            milik{' '}
                            <span className="font-semibold text-[#1B2434]">
                                {restoreTarget?.applicant_name}
                            </span>
                            ? Status, dokumen, dan riwayat sebelumnya akan
                            dikembalikan utuh.
                        </DialogDescription>
                    </DialogHeader>

                    <DialogFooter className="gap-2 sm:gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            disabled={isRestoring}
                            onClick={() => setRestoreTarget(null)}
                            className="text-xs"
                        >
                            Batal
                        </Button>
                        <Button
                            type="button"
                            disabled={isRestoring}
                            onClick={handleConfirmRestore}
                            className="bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E3F91]"
                        >
                            {isRestoring ? (
                                <>
                                    <Loader2 className="h-3.5 w-3.5 animate-spin" />
                                    Memulihkan...
                                </>
                            ) : (
                                'Ya, Pulihkan Pengajuan'
                            )}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

AdminSubmissionsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard Admin',
            href: adminDashboard(),
        },
        {
            title: 'Pengajuan Warga',
            href: submissionsIndex(),
        },
    ],
};
