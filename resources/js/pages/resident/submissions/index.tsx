import { Head, Link, router } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowRight,
    ClipboardList,
    FileText,
    Filter,
    Loader2,
    Plus,
} from 'lucide-react';
import { useState } from 'react';
import { Pagination } from '@/components/admin/pagination';
import { EmptyState } from '@/components/public';
import {
    formatSubmissionDateTime,
    SubmissionStatusBadge,
} from '@/components/resident/submission-status-badge';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import { index as layananIndex } from '@/routes/layanan';
import {
    index as submissionsIndex,
    show as submissionsShow,
} from '@/routes/resident/submissions';
import type {
    PaginatedResidentSubmissions,
    ResidentSubmissionFilters,
    SubmissionStatusOption,
} from '@/types';

interface SubmissionsIndexProps {
    submissions: PaginatedResidentSubmissions;
    filters: ResidentSubmissionFilters;
    statusOptions: SubmissionStatusOption[];
}

export default function SubmissionsIndex({
    submissions,
    filters,
    statusOptions,
}: SubmissionsIndexProps) {
    const [isFiltering, setIsFiltering] = useState(false);
    const [filterError, setFilterError] = useState<string | null>(null);

    const activeStatus = filters.status || 'all';

    const handleStatusFilter = (nextStatus: string) => {
        if (nextStatus === activeStatus || isFiltering) {
            return;
        }

        setFilterError(null);
        const query = nextStatus === 'all' ? {} : { status: nextStatus };

        router.get(
            submissionsIndex.url({ query }),
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onStart: () => setIsFiltering(true),
                onError: () =>
                    setFilterError(
                        'Gagal memuat daftar pengajuan. Silakan coba kembali.',
                    ),
                onFinish: () => setIsFiltering(false),
            },
        );
    };

    const items = submissions.data;
    const isEmpty = items.length === 0;

    return (
        <>
            <Head title="Pengajuan Layanan Saya" />

            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 font-['Poppins',sans-serif] sm:p-6">
                {/* Header Halaman */}
                <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div className="space-y-1.5">
                            <span className="inline-flex items-center gap-1.5 rounded-md bg-[#EAF0FF] px-2.5 py-1 text-[11px] font-semibold text-[#2750B4]">
                                <ClipboardList className="h-3.5 w-3.5" />
                                Layanan Warga
                            </span>
                            <h1 className="text-xl font-bold tracking-tight text-[#0F1D3D] sm:text-2xl">
                                Pengajuan Layanan Saya
                            </h1>
                            <p className="max-w-2xl text-xs leading-relaxed text-slate-600 sm:text-sm">
                                Pantau status permohonan layanan desa, unduh
                                kembali dokumen persyaratan, dan kirim perbaikan
                                apabila diminta petugas.
                            </p>
                        </div>

                        <div className="flex shrink-0 items-center gap-2.5">
                            <Button
                                asChild
                                className="w-full bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E3F91] sm:w-auto"
                            >
                                <Link href={layananIndex()}>
                                    <Plus className="h-4 w-4" />
                                    Ajukan Layanan Baru
                                </Link>
                            </Button>
                        </div>
                    </div>
                </section>

                {/* Filter Status */}
                <section className="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs sm:p-5">
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div className="flex items-center gap-2 text-xs font-semibold text-[#1B2434]">
                            <Filter className="h-3.5 w-3.5 text-[#2750B4]" />
                            <span>Filter Status Pengajuan</span>
                            {isFiltering && (
                                <Loader2 className="h-3.5 w-3.5 animate-spin text-[#2750B4]" />
                            )}
                        </div>
                        <p className="text-xs text-slate-500">
                            Total sesuai filter:{' '}
                            <span className="font-semibold text-[#0F1D3D]">
                                {submissions.total}
                            </span>{' '}
                            pengajuan
                        </p>
                    </div>

                    <div className="mt-3 flex gap-2 overflow-x-auto pb-1">
                        <button
                            type="button"
                            disabled={isFiltering}
                            onClick={() => handleStatusFilter('all')}
                            className={cn(
                                'shrink-0 rounded-lg border px-3 py-1.5 text-xs font-medium transition-colors',
                                activeStatus === 'all'
                                    ? 'border-[#2750B4] bg-[#2750B4] text-white'
                                    : 'border-slate-200 bg-[#F7F8FA] text-[#1B2434] hover:border-[#2750B4]/40 hover:bg-[#EAF0FF]/60 hover:text-[#2750B4]',
                            )}
                        >
                            Semua Status
                        </button>

                        {statusOptions.map((option) => (
                            <button
                                key={option.value}
                                type="button"
                                disabled={isFiltering}
                                onClick={() => handleStatusFilter(option.value)}
                                className={cn(
                                    'shrink-0 rounded-lg border px-3 py-1.5 text-xs font-medium transition-colors',
                                    activeStatus === option.value
                                        ? 'border-[#2750B4] bg-[#2750B4] text-white'
                                        : 'border-slate-200 bg-[#F7F8FA] text-[#1B2434] hover:border-[#2750B4]/40 hover:bg-[#EAF0FF]/60 hover:text-[#2750B4]',
                                )}
                            >
                                {option.label}
                            </button>
                        ))}
                    </div>

                    {filterError && (
                        <div
                            role="alert"
                            className="mt-3 flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-700"
                        >
                            <AlertCircle className="h-4 w-4 shrink-0" />
                            <span>{filterError}</span>
                        </div>
                    )}
                </section>

                {/* Daftar Pengajuan / Empty State */}
                <section className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xs">
                    {isEmpty ? (
                        <div className="p-6">
                            {activeStatus !== 'all' ? (
                                <EmptyState
                                    title="Tidak Ada Pengajuan dengan Status Ini"
                                    description="Belum ada permohonan Anda yang cocok dengan filter status yang dipilih."
                                    actionLabel="Tampilkan Semua Status"
                                    onAction={() => handleStatusFilter('all')}
                                />
                            ) : (
                                <EmptyState
                                    icon={FileText}
                                    title="Belum Ada Pengajuan Layanan"
                                    description="Anda belum pernah mengirimkan permohonan layanan desa. Pilih layanan yang tersedia di katalog untuk mulai mengajukan."
                                    actionLabel="Jelajahi Katalog Layanan"
                                    onAction={() =>
                                        router.visit(layananIndex.url())
                                    }
                                />
                            )}
                        </div>
                    ) : (
                        <>
                            {/* Tabel Desktop */}
                            <div className="hidden overflow-x-auto md:block">
                                <table className="w-full text-left text-xs">
                                    <thead className="border-b border-slate-200 bg-[#F7F8FA] text-[11px] font-semibold tracking-wide text-slate-600 uppercase">
                                        <tr>
                                            <th className="px-5 py-3.5">
                                                No. Pengajuan
                                            </th>
                                            <th className="px-5 py-3.5">
                                                Layanan Desa
                                            </th>
                                            <th className="px-5 py-3.5">
                                                Tanggal Pengajuan
                                            </th>
                                            <th className="px-5 py-3.5">
                                                Status
                                            </th>
                                            <th className="px-5 py-3.5 text-center">
                                                Dokumen
                                            </th>
                                            <th className="px-5 py-3.5 text-right">
                                                Aksi
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-200">
                                        {items.map((item) => (
                                            <tr
                                                key={item.id}
                                                className="transition-colors hover:bg-[#F7F8FA]/70"
                                            >
                                                <td className="px-5 py-4 font-mono text-xs font-semibold text-[#0F1D3D]">
                                                    {item.submission_number}
                                                </td>
                                                <td className="px-5 py-4">
                                                    <p className="font-semibold text-[#1B2434]">
                                                        {
                                                            item.service_title_snapshot
                                                        }
                                                    </p>
                                                    <p className="mt-0.5 text-[11px] text-slate-500">
                                                        {
                                                            item.service_category_snapshot
                                                        }
                                                    </p>
                                                </td>
                                                <td className="px-5 py-4 whitespace-nowrap text-slate-600">
                                                    {formatSubmissionDateTime(
                                                        item.submitted_at,
                                                    )}
                                                </td>
                                                <td className="px-5 py-4">
                                                    <SubmissionStatusBadge
                                                        status={item.status}
                                                        label={
                                                            item.status_label
                                                        }
                                                    />
                                                </td>
                                                <td className="px-5 py-4 text-center">
                                                    <span className="inline-flex items-center gap-1 rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700">
                                                        <FileText className="h-3 w-3 text-slate-500" />
                                                        {item.documents_count}{' '}
                                                        berkas
                                                    </span>
                                                </td>
                                                <td className="px-5 py-4 text-right">
                                                    <Button
                                                        asChild
                                                        variant="outline"
                                                        size="sm"
                                                        className="border-slate-200 bg-white text-xs font-semibold text-[#2750B4] hover:border-[#2750B4] hover:bg-[#EAF0FF]"
                                                    >
                                                        <Link
                                                            href={submissionsShow(
                                                                item.id,
                                                            )}
                                                            prefetch
                                                        >
                                                            Lihat Detail
                                                            <ArrowRight className="h-3.5 w-3.5" />
                                                        </Link>
                                                    </Button>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>

                            {/* Kartu Daftar Mobile */}
                            <ul className="divide-y divide-slate-200 md:hidden">
                                {items.map((item) => (
                                    <li key={item.id} className="space-y-3 p-4">
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <span className="font-mono text-xs font-bold text-[#0F1D3D]">
                                                {item.submission_number}
                                            </span>
                                            <SubmissionStatusBadge
                                                status={item.status}
                                                label={item.status_label}
                                            />
                                        </div>

                                        <div>
                                            <p className="text-sm font-semibold text-[#1B2434]">
                                                {item.service_title_snapshot}
                                            </p>
                                            <p className="mt-0.5 text-xs text-slate-500">
                                                {item.service_category_snapshot}
                                            </p>
                                        </div>

                                        <div className="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600">
                                            <span>
                                                Diajukan:{' '}
                                                {formatSubmissionDateTime(
                                                    item.submitted_at,
                                                )}
                                            </span>
                                            <span>
                                                {item.documents_count} dokumen
                                            </span>
                                        </div>

                                        <Button
                                            asChild
                                            variant="outline"
                                            size="sm"
                                            className="w-full border-[#2750B4]/35 bg-white text-xs font-semibold text-[#2750B4] hover:bg-[#EAF0FF]"
                                        >
                                            <Link
                                                href={submissionsShow(item.id)}
                                                prefetch
                                            >
                                                Lihat Detail Pengajuan
                                                <ArrowRight className="h-3.5 w-3.5" />
                                            </Link>
                                        </Button>
                                    </li>
                                ))}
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
        </>
    );
}

SubmissionsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
        {
            title: 'Pengajuan Layanan',
            href: submissionsIndex(),
        },
    ],
};
