import {
    AlertTriangle,
    BadgeCheck,
    CheckCircle2,
    Clock,
    FileSearch,
    RefreshCw,
    XCircle,
    type LucideIcon,
} from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import type {
    DocumentVerificationStatusValue,
    SubmissionStatusValue,
} from '@/types';

interface StatusStyleConfig {
    defaultLabel: string;
    className: string;
    icon: LucideIcon;
}

const submissionStatusConfigs: Record<
    SubmissionStatusValue,
    StatusStyleConfig
> = {
    submitted: {
        defaultLabel: 'Diajukan',
        className: 'border-slate-300 bg-slate-100 text-slate-700',
        icon: Clock,
    },
    under_review: {
        defaultLabel: 'Sedang Diperiksa',
        className: 'border-[#2750B4]/30 bg-[#EAF0FF] text-[#2750B4]',
        icon: FileSearch,
    },
    revision_requested: {
        defaultLabel: 'Perlu Perbaikan',
        className: 'border-amber-300 bg-amber-50 text-amber-800',
        icon: AlertTriangle,
    },
    resubmitted: {
        defaultLabel: 'Diajukan Ulang',
        className: 'border-indigo-300 bg-indigo-50 text-indigo-700',
        icon: RefreshCw,
    },
    approved: {
        defaultLabel: 'Disetujui',
        className: 'border-emerald-300 bg-emerald-50 text-emerald-700',
        icon: CheckCircle2,
    },
    rejected: {
        defaultLabel: 'Ditolak',
        className: 'border-red-300 bg-red-50 text-red-700',
        icon: XCircle,
    },
    completed: {
        defaultLabel: 'Selesai',
        className: 'border-emerald-400 bg-emerald-100 text-emerald-800',
        icon: BadgeCheck,
    },
};

const documentVerificationConfigs: Record<
    DocumentVerificationStatusValue,
    StatusStyleConfig
> = {
    pending: {
        defaultLabel: 'Menunggu Pemeriksaan',
        className: 'border-slate-300 bg-slate-100 text-slate-700',
        icon: Clock,
    },
    accepted: {
        defaultLabel: 'Diterima',
        className: 'border-emerald-300 bg-emerald-50 text-emerald-700',
        icon: CheckCircle2,
    },
    revision_needed: {
        defaultLabel: 'Perlu Diperbaiki',
        className: 'border-amber-300 bg-amber-50 text-amber-800',
        icon: AlertTriangle,
    },
};

export function SubmissionStatusBadge({
    status,
    label,
    className,
}: {
    status: SubmissionStatusValue;
    label?: string;
    className?: string;
}) {
    const config = submissionStatusConfigs[status];
    const Icon = config.icon;

    return (
        <Badge
            variant="outline"
            className={cn(
                'rounded-md px-2.5 py-1 text-[11px] font-semibold',
                config.className,
                className,
            )}
        >
            <Icon className="h-3.5 w-3.5 shrink-0" />
            <span>{label ?? config.defaultLabel}</span>
        </Badge>
    );
}

export function DocumentVerificationBadge({
    status,
    label,
    className,
}: {
    status: DocumentVerificationStatusValue;
    label?: string;
    className?: string;
}) {
    const config = documentVerificationConfigs[status];
    const Icon = config.icon;

    return (
        <Badge
            variant="outline"
            className={cn(
                'rounded-md px-2.5 py-0.5 text-[11px] font-semibold',
                config.className,
                className,
            )}
        >
            <Icon className="h-3 w-3 shrink-0" />
            <span>{label ?? config.defaultLabel}</span>
        </Badge>
    );
}

export function formatSubmissionDateTime(iso: string | null): string {
    if (!iso) {
        return '-';
    }

    const parsed = new Date(iso);

    if (Number.isNaN(parsed.getTime())) {
        return '-';
    }

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        timeZone: 'Asia/Jakarta',
    }).format(parsed);
}

export function formatSubmissionFileSize(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} B`;
    }

    const kb = bytes / 1024;

    if (kb < 1024) {
        return `${Math.round(kb)} KB`;
    }

    return `${(kb / 1024).toFixed(2)} MB`;
}

export interface SubmissionGuidance {
    title: string;
    description: string;
    toneClass: string;
}

export function getSubmissionStatusGuidance(
    status: SubmissionStatusValue,
    canResubmit: boolean,
): SubmissionGuidance {
    switch (status) {
        case 'submitted':
            return {
                title: 'Pengajuan Berhasil Dikirim',
                description:
                    'Permohonan Anda telah tercatat di sistem dan menunggu pemeriksaan oleh petugas pelayanan desa.',
                toneClass: 'border-slate-200 bg-slate-50 text-[#1B2434]',
            };
        case 'under_review':
            return {
                title: 'Sedang Dalam Pemeriksaan Petugas',
                description:
                    'Petugas desa sedang memverifikasi data pemohon dan kelengkapan dokumen persyaratan Anda.',
                toneClass: 'border-[#2750B4]/25 bg-[#EAF0FF]/60 text-[#0F1D3D]',
            };
        case 'revision_requested':
            return {
                title: 'Perbaikan Data atau Dokumen Diperlukan',
                description: canResubmit
                    ? 'Periksa dokumen yang bertanda "Perlu Diperbaiki" beserta catatannya, lalu kirim ulang perbaikan Anda melalui tombol di bawah.'
                    : 'Petugas meminta perbaikan pada pengajuan Anda. Silakan ikuti instruksi perbaikan pada masing-masing dokumen.',
                toneClass: 'border-amber-300 bg-amber-50 text-amber-950',
            };
        case 'resubmitted':
            return {
                title: 'Perbaikan Telah Dikirim Ulang',
                description:
                    'Pembaruan data dan dokumen Anda telah diterima kembali dan menunggu pemeriksaan ulang dari petugas desa.',
                toneClass: 'border-indigo-200 bg-indigo-50/70 text-indigo-950',
            };
        case 'approved':
            return {
                title: 'Pengajuan Disetujui',
                description:
                    'Permohonan Anda telah disetujui dan sedang dalam tahap penyelesaian layanan oleh kantor desa.',
                toneClass:
                    'border-emerald-200 bg-emerald-50/80 text-emerald-950',
            };
        case 'rejected':
            return {
                title: 'Pengajuan Ditolak',
                description:
                    'Permohonan ini tidak dapat diproses lebih lanjut. Periksa catatan riwayat atau ajukan layanan kembali jika persyaratan sudah terpenuhi.',
                toneClass: 'border-red-200 bg-red-50/80 text-red-950',
            };
        case 'completed':
            return {
                title: 'Layanan Selesai Diproses',
                description:
                    'Seluruh proses pelayanan untuk pengajuan ini telah selesai dilaksanakan.',
                toneClass: 'border-emerald-300 bg-emerald-50 text-emerald-950',
            };
    }
}
