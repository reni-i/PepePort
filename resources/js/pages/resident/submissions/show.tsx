import { Head, Link, setLayoutProps, useForm } from '@inertiajs/react';
import {
    AlertCircle,
    AlertTriangle,
    ArrowLeft,
    CheckCircle2,
    Clock,
    Download,
    ExternalLink,
    FileText,
    History,
    Loader2,
    RefreshCw,
    RotateCcw,
    Send,
    Upload,
    User,
} from 'lucide-react';
import { useRef, useState, type ChangeEvent, type FormEvent } from 'react';
import InputError from '@/components/input-error';
import {
    SubmissionDocumentsPicker,
    validateResidentDocumentFile,
    type StagedSubmissionDocument,
} from '@/components/resident/submission-documents-picker';
import {
    DocumentVerificationBadge,
    formatSubmissionDateTime,
    formatSubmissionFileSize,
    getSubmissionStatusGuidance,
    SubmissionStatusBadge,
} from '@/components/resident/submission-status-badge';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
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
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import { show as layananShow } from '@/routes/layanan';
import {
    index as submissionsIndex,
    resubmit as submissionsResubmit,
    show as submissionsShow,
} from '@/routes/resident/submissions';
import type {
    ResidentSubmissionDetail,
    ResidentSubmissionDocument,
    ResidentSubmissionHistory,
    SubmissionUploadLimits,
} from '@/types';

interface SubmissionsShowProps {
    submission: ResidentSubmissionDetail;
    documents: ResidentSubmissionDocument[];
    histories: ResidentSubmissionHistory[];
}

interface StagedReplacementFile {
    document_id: number;
    document_label: string;
    file: File;
}

interface ResubmitFormValues {
    applicant_name: string;
    applicant_phone: string;
    applicant_address: string;
    purpose_notes: string;
    replace_documents: Array<{
        document_id: number;
        document_label: string;
        file: File;
    }>;
    documents: Array<{
        document_label: string;
        requirement_key: string;
        file: File;
    }>;
}

const RESUBMIT_UPLOAD_LIMITS: SubmissionUploadLimits = {
    max_documents: 10,
    max_file_size_kb: 5120,
    allowed_extensions: ['pdf', 'jpg', 'jpeg', 'png', 'webp'],
};

export default function SubmissionsShow({
    submission,
    documents,
    histories,
}: SubmissionsShowProps) {
    setLayoutProps({
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
            {
                title: 'Pengajuan Layanan',
                href: submissionsIndex(),
            },
            {
                title: submission.submission_number,
                href: submissionsShow(submission.id),
            },
        ],
    });

    const [isResubmitOpen, setIsResubmitOpen] = useState(
        submission.can_resubmit,
    );
    const [confirmResubmitOpen, setConfirmResubmitOpen] = useState(false);
    const [replacements, setReplacements] = useState<
        Record<number, StagedReplacementFile>
    >({});
    const [replacementClientErrors, setReplacementClientErrors] = useState<
        Record<number, string>
    >({});
    const [newDocuments, setNewDocuments] = useState<
        StagedSubmissionDocument[]
    >([]);

    const replacementFileInputsRef = useRef<
        Record<number, HTMLInputElement | null>
    >({});

    const resubmitForm = useForm<ResubmitFormValues>({
        applicant_name: submission.applicant_name,
        applicant_phone: submission.applicant_phone,
        applicant_address: submission.applicant_address,
        purpose_notes: submission.purpose_notes ?? '',
        replace_documents: [],
        documents: [],
    });

    const errorBag = resubmitForm.errors as Record<string, string | undefined>;
    const errorEntries = Object.entries(errorBag).filter(
        (entry): entry is [string, string] => Boolean(entry[1]),
    );

    const guidance = getSubmissionStatusGuidance(
        submission.status,
        submission.can_resubmit,
    );

    const revisionDocuments = documents.filter(
        (doc) => doc.verification_status === 'revision_needed',
    );

    const checkedRequirements = Array.isArray(
        submission.form_payload?.checked_requirements,
    )
        ? submission.form_payload.checked_requirements.filter(
              (item): item is string => typeof item === 'string',
          )
        : [];

    const replacementList = Object.values(replacements);
    const totalAfterResubmit = documents.length + newDocuments.length;

    const handlePickReplacementFile = (
        doc: ResidentSubmissionDocument,
        event: ChangeEvent<HTMLInputElement>,
    ) => {
        const file = event.target.files?.[0];
        event.target.value = '';

        if (!file) {
            return;
        }

        const validationError = validateResidentDocumentFile(
            file,
            RESUBMIT_UPLOAD_LIMITS,
        );

        if (validationError !== null) {
            setReplacementClientErrors((prev) => ({
                ...prev,
                [doc.id]: validationError,
            }));

            return;
        }

        setReplacementClientErrors((prev) => {
            const next = { ...prev };
            delete next[doc.id];

            return next;
        });

        setReplacements((prev) => ({
            ...prev,
            [doc.id]: {
                document_id: doc.id,
                document_label: doc.document_label,
                file,
            },
        }));
    };

    const handleCancelReplacement = (documentId: number) => {
        setReplacements((prev) => {
            const next = { ...prev };
            delete next[documentId];

            return next;
        });
        setReplacementClientErrors((prev) => {
            const next = { ...prev };
            delete next[documentId];

            return next;
        });
    };

    const handleUpdateReplacementLabel = (
        documentId: number,
        label: string,
    ) => {
        setReplacements((prev) => {
            const current = prev[documentId];

            if (!current) {
                return prev;
            }

            return {
                ...prev,
                [documentId]: {
                    ...current,
                    document_label: label,
                },
            };
        });
    };

    const handleResubmitSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (!submission.can_resubmit || resubmitForm.processing) {
            return;
        }

        resubmitForm.clearErrors();

        let hasLocalError = false;

        if (resubmitForm.data.applicant_name.trim() === '') {
            resubmitForm.setError(
                'applicant_name',
                'Nama pemohon wajib diisi.',
            );
            hasLocalError = true;
        }

        if (resubmitForm.data.applicant_phone.trim() === '') {
            resubmitForm.setError(
                'applicant_phone',
                'Nomor telepon pemohon wajib diisi.',
            );
            hasLocalError = true;
        }

        if (resubmitForm.data.applicant_address.trim() === '') {
            resubmitForm.setError(
                'applicant_address',
                'Alamat pemohon wajib diisi.',
            );
            hasLocalError = true;
        }

        if (totalAfterResubmit > RESUBMIT_UPLOAD_LIMITS.max_documents) {
            resubmitForm.setError(
                'documents',
                `Total dokumen setelah penambahan maksimal ${RESUBMIT_UPLOAD_LIMITS.max_documents} berkas.`,
            );
            hasLocalError = true;
        }

        newDocuments.forEach((doc, idx) => {
            if (doc.document_label.trim() === '') {
                resubmitForm.setError(
                    `documents.${idx}.document_label` as keyof ResubmitFormValues,
                    'Nama dokumen persyaratan wajib diisi.',
                );
                hasLocalError = true;
            }
        });

        if (hasLocalError) {
            return;
        }

        setConfirmResubmitOpen(true);
    };

    const handleConfirmedResubmit = () => {
        if (!submission.can_resubmit || resubmitForm.processing) {
            return;
        }

        resubmitForm.transform((data) => ({
            applicant_name: data.applicant_name.trim(),
            applicant_phone: data.applicant_phone.trim(),
            applicant_address: data.applicant_address.trim(),
            purpose_notes: data.purpose_notes.trim(),
            ...(replacementList.length > 0
                ? {
                      replace_documents: replacementList.map((item) => ({
                          document_id: item.document_id,
                          ...(item.document_label.trim() !== ''
                              ? { document_label: item.document_label.trim() }
                              : {}),
                          file: item.file,
                      })),
                  }
                : {}),
            ...(newDocuments.length > 0
                ? {
                      documents: newDocuments.map((doc) => ({
                          document_label: doc.document_label.trim(),
                          ...(doc.requirement_key
                              ? { requirement_key: doc.requirement_key }
                              : {}),
                          file: doc.file,
                      })),
                  }
                : {}),
        }));

        resubmitForm.post(submissionsResubmit.url(submission.id), {
            forceFormData: true,
            preserveScroll: true,
            onError: () => {
                setConfirmResubmitOpen(false);
            },
            onSuccess: () => {
                setConfirmResubmitOpen(false);
                setReplacements({});
                setReplacementClientErrors({});
                setNewDocuments([]);
                setIsResubmitOpen(false);
            },
        });
    };

    return (
        <>
            <Head title={`Pengajuan ${submission.submission_number}`} />

            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 font-['Poppins',sans-serif] sm:p-6">
                {/* Header Detail Pengajuan */}
                <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div className="space-y-2">
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="rounded-md bg-[#F7F8FA] px-2.5 py-1 font-mono text-xs font-bold text-[#0F1D3D] ring-1 ring-slate-200">
                                    {submission.submission_number}
                                </span>
                                <SubmissionStatusBadge
                                    status={submission.status}
                                    label={submission.status_label}
                                />
                            </div>

                            <h1 className="text-xl font-bold tracking-tight text-[#0F1D3D] sm:text-2xl">
                                {submission.service_title_snapshot}
                            </h1>
                            <p className="text-xs text-slate-600 sm:text-sm">
                                Kategori:{' '}
                                <span className="font-medium text-[#1B2434]">
                                    {submission.service_category_snapshot}
                                </span>{' '}
                                • Diajukan pada{' '}
                                <span className="font-medium text-[#1B2434]">
                                    {formatSubmissionDateTime(
                                        submission.submitted_at,
                                    )}
                                </span>
                            </p>
                        </div>

                        <div className="flex shrink-0 flex-wrap items-center gap-2">
                            {submission.can_resubmit && (
                                <Button
                                    type="button"
                                    size="sm"
                                    onClick={() =>
                                        setIsResubmitOpen((prev) => !prev)
                                    }
                                    className="bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E3F91]"
                                >
                                    <RefreshCw className="h-3.5 w-3.5" />
                                    {isResubmitOpen
                                        ? 'Tutup Form Perbaikan'
                                        : 'Kirim Ulang Perbaikan'}
                                </Button>
                            )}
                            <Button
                                asChild
                                variant="outline"
                                size="sm"
                                className="border-slate-200 bg-white text-xs font-medium text-[#1B2434]"
                            >
                                <Link href={submissionsIndex()}>
                                    <ArrowLeft className="h-3.5 w-3.5" />
                                    Kembali ke Daftar
                                </Link>
                            </Button>
                        </div>
                    </div>

                    {/* Panduan Status Mudah Dipahami */}
                    <div
                        className={cn(
                            'mt-5 rounded-xl border p-4',
                            guidance.toneClass,
                        )}
                    >
                        <p className="text-xs font-bold sm:text-sm">
                            {guidance.title}
                        </p>
                        <p className="mt-1 text-xs leading-relaxed opacity-90">
                            {guidance.description}
                        </p>
                    </div>
                </section>

                {/* Form Kirim Ulang Perbaikan (Hanya Jika can_resubmit === true) */}
                {submission.can_resubmit && isResubmitOpen && (
                    <section className="rounded-xl border-2 border-amber-300 bg-white p-5 shadow-2xs sm:p-6">
                        <div className="flex flex-col gap-2 border-b border-slate-200 pb-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <div className="inline-flex items-center gap-1.5 text-xs font-bold text-amber-800">
                                    <AlertTriangle className="h-4 w-4" />
                                    <span>Kirim Ulang Perbaikan Pengajuan</span>
                                </div>
                                <p className="mt-1 text-xs leading-relaxed text-slate-600">
                                    Perbaiki data pemohon, ganti berkas yang
                                    perlu diperjelas, atau tambahkan dokumen
                                    baru. Dokumen lama yang tidak Anda ganti
                                    akan tetap dipertahankan.
                                </p>
                            </div>
                        </div>

                        {revisionDocuments.length > 0 && (
                            <div className="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4">
                                <p className="text-xs font-bold text-amber-900">
                                    Instruksi Perbaikan Dokumen:
                                </p>
                                <ul className="mt-2 space-y-1.5 text-xs text-amber-900">
                                    {revisionDocuments.map((doc) => (
                                        <li key={doc.id}>
                                            <span className="font-semibold">
                                                {doc.document_label}:
                                            </span>{' '}
                                            {doc.revision_note ??
                                                'Silakan unggah ulang berkas yang lebih jelas.'}
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        )}

                        {errorEntries.length > 0 && (
                            <Alert
                                variant="destructive"
                                className="mt-4 border-red-200 bg-red-50 text-red-900"
                            >
                                <AlertCircle className="h-4 w-4 text-red-600" />
                                <AlertTitle className="text-xs font-bold text-red-900">
                                    Gagal Mengirim Ulang Perbaikan
                                </AlertTitle>
                                <AlertDescription className="text-xs text-red-800">
                                    <ul className="mt-1 list-disc space-y-0.5 pl-4">
                                        {errorEntries.map(([key, msg]) => (
                                            <li key={key}>{msg}</li>
                                        ))}
                                    </ul>
                                </AlertDescription>
                            </Alert>
                        )}

                        <form
                            onSubmit={handleResubmitSubmit}
                            className="mt-5 space-y-6"
                        >
                            {/* Data Pemohon untuk Perbaikan */}
                            <div className="space-y-4">
                                <h3 className="text-sm font-bold text-[#0F1D3D]">
                                    1. Perbarui Data Pemohon (Jika Diperlukan)
                                </h3>
                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div className="space-y-1.5">
                                        <Label
                                            htmlFor="resubmit_applicant_name"
                                            className="text-xs font-semibold text-[#1B2434]"
                                        >
                                            Nama Pemohon{' '}
                                            <span className="text-red-600">
                                                *
                                            </span>
                                        </Label>
                                        <Input
                                            id="resubmit_applicant_name"
                                            type="text"
                                            required
                                            maxLength={150}
                                            value={
                                                resubmitForm.data.applicant_name
                                            }
                                            onChange={(e) =>
                                                resubmitForm.setData(
                                                    'applicant_name',
                                                    e.target.value,
                                                )
                                            }
                                            className="h-10 text-sm"
                                        />
                                        <InputError
                                            message={errorBag.applicant_name}
                                        />
                                    </div>

                                    <div className="space-y-1.5">
                                        <Label
                                            htmlFor="resubmit_applicant_phone"
                                            className="text-xs font-semibold text-[#1B2434]"
                                        >
                                            Nomor Telepon / WhatsApp{' '}
                                            <span className="text-red-600">
                                                *
                                            </span>
                                        </Label>
                                        <Input
                                            id="resubmit_applicant_phone"
                                            type="tel"
                                            required
                                            maxLength={30}
                                            value={
                                                resubmitForm.data
                                                    .applicant_phone
                                            }
                                            onChange={(e) =>
                                                resubmitForm.setData(
                                                    'applicant_phone',
                                                    e.target.value,
                                                )
                                            }
                                            className="h-10 text-sm"
                                        />
                                        <InputError
                                            message={errorBag.applicant_phone}
                                        />
                                    </div>
                                </div>

                                <div className="space-y-1.5">
                                    <Label
                                        htmlFor="resubmit_applicant_address"
                                        className="text-xs font-semibold text-[#1B2434]"
                                    >
                                        Alamat Lengkap{' '}
                                        <span className="text-red-600">*</span>
                                    </Label>
                                    <Textarea
                                        id="resubmit_applicant_address"
                                        rows={2}
                                        required
                                        maxLength={1000}
                                        value={
                                            resubmitForm.data.applicant_address
                                        }
                                        onChange={(e) =>
                                            resubmitForm.setData(
                                                'applicant_address',
                                                e.target.value,
                                            )
                                        }
                                        className="text-sm"
                                    />
                                    <InputError
                                        message={errorBag.applicant_address}
                                    />
                                </div>

                                <div className="space-y-1.5">
                                    <Label
                                        htmlFor="resubmit_purpose_notes"
                                        className="text-xs font-semibold text-[#1B2434]"
                                    >
                                        Keterangan / Keperluan Tambahan
                                    </Label>
                                    <Textarea
                                        id="resubmit_purpose_notes"
                                        rows={2}
                                        maxLength={2000}
                                        value={resubmitForm.data.purpose_notes}
                                        onChange={(e) =>
                                            resubmitForm.setData(
                                                'purpose_notes',
                                                e.target.value,
                                            )
                                        }
                                        className="text-sm"
                                    />
                                    <InputError
                                        message={errorBag.purpose_notes}
                                    />
                                </div>
                            </div>

                            {/* Penggantian Dokumen Lama */}
                            <div className="space-y-3 border-t border-slate-200 pt-5">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h3 className="text-sm font-bold text-[#0F1D3D]">
                                            2. Ganti Dokumen Lama (Opsional)
                                        </h3>
                                        <p className="mt-0.5 text-xs text-slate-600">
                                            Dokumen lama yang tidak diganti
                                            tetap dipertahankan di pengajuan.
                                        </p>
                                    </div>
                                    <span className="text-[11px] font-semibold text-slate-600">
                                        {documents.length} dokumen tersimpan
                                    </span>
                                </div>

                                <InputError
                                    message={errorBag.replace_documents}
                                />

                                {documents.length === 0 ? (
                                    <p className="text-xs text-slate-500 italic">
                                        Belum ada dokumen lama pada pengajuan
                                        ini.
                                    </p>
                                ) : (
                                    <ul className="space-y-3">
                                        {documents.map((doc) => {
                                            const stagedReplacement =
                                                replacements[doc.id];
                                            const clientErr =
                                                replacementClientErrors[doc.id];
                                            const replaceIndex =
                                                replacementList.findIndex(
                                                    (item) =>
                                                        item.document_id ===
                                                        doc.id,
                                                );
                                            const serverFileErr =
                                                replaceIndex >= 0
                                                    ? errorBag[
                                                          `replace_documents.${replaceIndex}.file`
                                                      ]
                                                    : undefined;

                                            return (
                                                <li
                                                    key={doc.id}
                                                    className={cn(
                                                        'rounded-xl border p-4',
                                                        doc.verification_status ===
                                                            'revision_needed'
                                                            ? 'border-amber-300 bg-amber-50/40'
                                                            : 'border-slate-200 bg-[#F7F8FA]',
                                                    )}
                                                >
                                                    <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                                        <div className="space-y-1">
                                                            <div className="flex flex-wrap items-center gap-2">
                                                                <span className="text-xs font-bold text-[#1B2434]">
                                                                    {
                                                                        doc.document_label
                                                                    }
                                                                </span>
                                                                <DocumentVerificationBadge
                                                                    status={
                                                                        doc.verification_status
                                                                    }
                                                                    label={
                                                                        doc.verification_status_label
                                                                    }
                                                                />
                                                            </div>
                                                            <p className="text-[11px] text-slate-600">
                                                                Berkas saat ini:{' '}
                                                                {
                                                                    doc.original_name
                                                                }{' '}
                                                                (
                                                                {formatSubmissionFileSize(
                                                                    doc.file_size,
                                                                )}
                                                                )
                                                            </p>
                                                            {doc.revision_note && (
                                                                <p className="text-xs font-medium text-amber-800">
                                                                    Catatan:{' '}
                                                                    {
                                                                        doc.revision_note
                                                                    }
                                                                </p>
                                                            )}
                                                        </div>

                                                        <div className="shrink-0">
                                                            <input
                                                                ref={(el) => {
                                                                    replacementFileInputsRef.current[
                                                                        doc.id
                                                                    ] = el;
                                                                }}
                                                                type="file"
                                                                accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp"
                                                                disabled={
                                                                    resubmitForm.processing
                                                                }
                                                                onChange={(e) =>
                                                                    handlePickReplacementFile(
                                                                        doc,
                                                                        e,
                                                                    )
                                                                }
                                                                className="sr-only"
                                                            />
                                                            {stagedReplacement ? (
                                                                <Button
                                                                    type="button"
                                                                    variant="outline"
                                                                    size="sm"
                                                                    disabled={
                                                                        resubmitForm.processing
                                                                    }
                                                                    onClick={() =>
                                                                        handleCancelReplacement(
                                                                            doc.id,
                                                                        )
                                                                    }
                                                                    className="border-slate-300 bg-white text-xs text-slate-700"
                                                                >
                                                                    <RotateCcw className="h-3.5 w-3.5" />
                                                                    Batal Ganti
                                                                </Button>
                                                            ) : (
                                                                <Button
                                                                    type="button"
                                                                    variant="outline"
                                                                    size="sm"
                                                                    disabled={
                                                                        resubmitForm.processing
                                                                    }
                                                                    onClick={() =>
                                                                        replacementFileInputsRef.current[
                                                                            doc
                                                                                .id
                                                                        ]?.click()
                                                                    }
                                                                    className="border-[#2750B4]/35 bg-white text-xs font-semibold text-[#2750B4] hover:bg-[#EAF0FF]"
                                                                >
                                                                    <Upload className="h-3.5 w-3.5" />
                                                                    Ganti Berkas
                                                                </Button>
                                                            )}
                                                        </div>
                                                    </div>

                                                    {stagedReplacement && (
                                                        <div className="mt-3 space-y-2 rounded-lg border border-[#2750B4]/25 bg-white p-3">
                                                            <p className="text-[11px] font-semibold text-[#2750B4]">
                                                                Berkas Pengganti
                                                                Dipilih:{' '}
                                                                {
                                                                    stagedReplacement
                                                                        .file
                                                                        .name
                                                                }{' '}
                                                                (
                                                                {formatSubmissionFileSize(
                                                                    stagedReplacement
                                                                        .file
                                                                        .size,
                                                                )}
                                                                )
                                                            </p>
                                                            <div className="space-y-1">
                                                                <Label
                                                                    htmlFor={`replace-label-${doc.id}`}
                                                                    className="text-[11px] font-medium text-slate-700"
                                                                >
                                                                    Nama Dokumen
                                                                    Pengganti
                                                                </Label>
                                                                <Input
                                                                    id={`replace-label-${doc.id}`}
                                                                    type="text"
                                                                    maxLength={
                                                                        200
                                                                    }
                                                                    value={
                                                                        stagedReplacement.document_label
                                                                    }
                                                                    onChange={(
                                                                        e,
                                                                    ) =>
                                                                        handleUpdateReplacementLabel(
                                                                            doc.id,
                                                                            e
                                                                                .target
                                                                                .value,
                                                                        )
                                                                    }
                                                                    className="h-8 text-xs"
                                                                />
                                                            </div>
                                                        </div>
                                                    )}

                                                    <InputError
                                                        message={
                                                            clientErr ??
                                                            serverFileErr
                                                        }
                                                        className="mt-2"
                                                    />
                                                </li>
                                            );
                                        })}
                                    </ul>
                                )}
                            </div>

                            {/* Tambah Dokumen Baru */}
                            <div className="space-y-3 border-t border-slate-200 pt-5">
                                <SubmissionDocumentsPicker
                                    documents={newDocuments}
                                    onChange={setNewDocuments}
                                    uploadLimits={RESUBMIT_UPLOAD_LIMITS}
                                    maxAllowedTotal={
                                        RESUBMIT_UPLOAD_LIMITS.max_documents
                                    }
                                    existingCount={documents.length}
                                    requirements={
                                        submission.service_requirements_snapshot
                                    }
                                    errors={errorBag as Record<string, string>}
                                    disabled={resubmitForm.processing}
                                    heading="3. Tambah Dokumen Pendukung Baru (Opsional)"
                                />
                            </div>

                            <div className="flex flex-col-reverse gap-3 border-t border-slate-200 pt-4 sm:flex-row sm:items-center sm:justify-between">
                                <p className="text-xs text-slate-600">
                                    Total akhir dokumen:{' '}
                                    <span className="font-semibold text-[#0F1D3D]">
                                        {totalAfterResubmit} /{' '}
                                        {RESUBMIT_UPLOAD_LIMITS.max_documents}
                                    </span>{' '}
                                    berkas ({replacementList.length} diganti,{' '}
                                    {newDocuments.length} ditambah).
                                </p>
                                <Button
                                    type="submit"
                                    disabled={resubmitForm.processing}
                                    className="bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E3F91]"
                                >
                                    {resubmitForm.processing ? (
                                        <>
                                            <Loader2 className="h-4 w-4 animate-spin" />
                                            Mengirim Ulang...
                                        </>
                                    ) : (
                                        <>
                                            <Send className="h-4 w-4" />
                                            Kirim Ulang Perbaikan
                                        </>
                                    )}
                                </Button>
                            </div>
                        </form>
                    </section>
                )}

                <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                    {/* Kolom Kiri: Data Pemohon, Dokumen, dan Informasi Layanan */}
                    <div className="space-y-6 lg:col-span-8">
                        {/* Identitas Pemohon */}
                        <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
                            <div className="flex items-center gap-2 border-b border-slate-100 pb-3">
                                <User className="h-4 w-4 text-[#2750B4]" />
                                <h2 className="text-base font-bold text-[#0F1D3D]">
                                    Data Pemohon &amp; Keperluan
                                </h2>
                            </div>

                            <dl className="mt-4 grid grid-cols-1 gap-4 text-xs sm:grid-cols-2">
                                <div>
                                    <dt className="font-semibold text-slate-500 uppercase">
                                        Nama Pemohon
                                    </dt>
                                    <dd className="mt-1 font-medium text-[#1B2434]">
                                        {submission.applicant_name}
                                    </dd>
                                </div>

                                <div>
                                    <dt className="font-semibold text-slate-500 uppercase">
                                        Nomor Telepon
                                    </dt>
                                    <dd className="mt-1 font-medium text-[#1B2434]">
                                        {submission.applicant_phone}
                                    </dd>
                                </div>

                                <div className="sm:col-span-2">
                                    <dt className="font-semibold text-slate-500 uppercase">
                                        Alamat
                                    </dt>
                                    <dd className="mt-1 leading-relaxed text-[#1B2434]">
                                        {submission.applicant_address}
                                    </dd>
                                </div>

                                {submission.purpose_notes && (
                                    <div className="sm:col-span-2">
                                        <dt className="font-semibold text-slate-500 uppercase">
                                            Keperluan / Keterangan Tambahan
                                        </dt>
                                        <dd className="mt-1 leading-relaxed text-[#1B2434]">
                                            {submission.purpose_notes}
                                        </dd>
                                    </div>
                                )}

                                {checkedRequirements.length > 0 && (
                                    <div className="sm:col-span-2">
                                        <dt className="font-semibold text-slate-500 uppercase">
                                            Persyaratan Ditandai Siap
                                        </dt>
                                        <dd className="mt-1.5 flex flex-wrap gap-1.5">
                                            {checkedRequirements.map(
                                                (req, idx) => (
                                                    <span
                                                        key={idx}
                                                        className="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-[#F7F8FA] px-2.5 py-1 text-[11px] text-[#1B2434]"
                                                    >
                                                        <CheckCircle2 className="h-3 w-3 text-[#2750B4]" />
                                                        {req}
                                                    </span>
                                                ),
                                            )}
                                        </dd>
                                    </div>
                                )}
                            </dl>
                        </section>

                        {/* Daftar Dokumen & Unduh Privat */}
                        <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
                            <div className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                                <div className="flex items-center gap-2">
                                    <FileText className="h-4 w-4 text-[#2750B4]" />
                                    <h2 className="text-base font-bold text-[#0F1D3D]">
                                        Dokumen Persyaratan ({documents.length})
                                    </h2>
                                </div>
                                <span className="text-[11px] font-medium text-slate-500">
                                    Tersimpan Privat
                                </span>
                            </div>

                            {documents.length === 0 ? (
                                <p className="mt-4 text-xs text-slate-500 italic">
                                    Tidak ada berkas dokumen yang dilampirkan
                                    pada pengajuan ini.
                                </p>
                            ) : (
                                <ul className="mt-4 space-y-3">
                                    {documents.map((doc) => (
                                        <li
                                            key={doc.id}
                                            className="rounded-xl border border-slate-200 bg-[#F7F8FA] p-4"
                                        >
                                            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                                <div className="min-w-0 space-y-1">
                                                    <div className="flex flex-wrap items-center gap-2">
                                                        <p className="text-xs font-bold text-[#0F1D3D]">
                                                            {doc.document_label}
                                                        </p>
                                                        <DocumentVerificationBadge
                                                            status={
                                                                doc.verification_status
                                                            }
                                                            label={
                                                                doc.verification_status_label
                                                            }
                                                        />
                                                    </div>
                                                    <p className="truncate text-[11px] text-slate-600">
                                                        {doc.original_name} •{' '}
                                                        {formatSubmissionFileSize(
                                                            doc.file_size,
                                                        )}{' '}
                                                        • Diunggah:{' '}
                                                        {formatSubmissionDateTime(
                                                            doc.created_at,
                                                        )}
                                                    </p>
                                                </div>

                                                <a
                                                    href={doc.download_url}
                                                    className="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-md border border-[#2750B4]/35 bg-white px-3 py-1.5 text-xs font-semibold text-[#2750B4] transition-colors hover:bg-[#EAF0FF] hover:text-[#1E3F91]"
                                                >
                                                    <Download className="h-3.5 w-3.5" />
                                                    Unduh Berkas
                                                </a>
                                            </div>

                                            {doc.revision_note && (
                                                <div className="mt-3 rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-900">
                                                    <span className="font-semibold">
                                                        Catatan Perbaikan
                                                        Dokumen:
                                                    </span>{' '}
                                                    {doc.revision_note}
                                                </div>
                                            )}
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </section>

                        {/* Snapshot Persyaratan & Prosedur Layanan */}
                        <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
                            <div className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                                <h2 className="text-base font-bold text-[#0F1D3D]">
                                    Snapshot Informasi Layanan
                                </h2>
                                <Link
                                    href={layananShow(
                                        submission.service_slug_snapshot,
                                    )}
                                    className="inline-flex items-center gap-1 text-xs font-semibold text-[#2750B4] hover:text-[#1E3F91]"
                                >
                                    Halaman Layanan
                                    <ExternalLink className="h-3 w-3" />
                                </Link>
                            </div>

                            <div className="mt-4 grid grid-cols-1 gap-6 md:grid-cols-2">
                                <div>
                                    <h3 className="text-xs font-bold text-slate-500 uppercase">
                                        Persyaratan Tercatat
                                    </h3>
                                    {submission.service_requirements_snapshot
                                        .length > 0 ? (
                                        <ul className="mt-2.5 space-y-2 text-xs text-slate-700">
                                            {submission.service_requirements_snapshot.map(
                                                (req, idx) => (
                                                    <li
                                                        key={idx}
                                                        className="flex items-start gap-2"
                                                    >
                                                        <CheckCircle2 className="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#2750B4]" />
                                                        <span>{req}</span>
                                                    </li>
                                                ),
                                            )}
                                        </ul>
                                    ) : (
                                        <p className="mt-2 text-xs text-slate-500 italic">
                                            Tidak ada persyaratan khusus.
                                        </p>
                                    )}
                                </div>

                                <div>
                                    <h3 className="text-xs font-bold text-slate-500 uppercase">
                                        Prosedur Tercatat
                                    </h3>
                                    {submission.service_procedures_snapshot
                                        .length > 0 ? (
                                        <ol className="mt-2.5 space-y-2 text-xs text-slate-700">
                                            {submission.service_procedures_snapshot.map(
                                                (step, idx) => (
                                                    <li
                                                        key={idx}
                                                        className="flex items-start gap-2"
                                                    >
                                                        <span className="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded bg-[#EAF0FF] text-[10px] font-bold text-[#2750B4]">
                                                            {idx + 1}
                                                        </span>
                                                        <span>{step}</span>
                                                    </li>
                                                ),
                                            )}
                                        </ol>
                                    ) : (
                                        <p className="mt-2 text-xs text-slate-500 italic">
                                            Tidak ada langkah prosedur tercatat.
                                        </p>
                                    )}
                                </div>
                            </div>
                        </section>
                    </div>

                    {/* Kolom Kanan: Waktu Pembaruan & Timeline Riwayat */}
                    <aside className="space-y-6 lg:col-span-4">
                        <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                            <div className="flex items-center gap-2 border-b border-slate-100 pb-3">
                                <Clock className="h-4 w-4 text-[#2750B4]" />
                                <h2 className="text-sm font-bold text-[#0F1D3D]">
                                    Linimasa Waktu
                                </h2>
                            </div>

                            <dl className="mt-4 space-y-3 text-xs">
                                <div className="flex justify-between gap-2">
                                    <dt className="text-slate-500">Diajukan</dt>
                                    <dd className="text-right font-medium text-[#1B2434]">
                                        {formatSubmissionDateTime(
                                            submission.submitted_at,
                                        )}
                                    </dd>
                                </div>
                                {submission.reviewed_at && (
                                    <div className="flex justify-between gap-2">
                                        <dt className="text-slate-500">
                                            Diperiksa
                                        </dt>
                                        <dd className="text-right font-medium text-[#1B2434]">
                                            {formatSubmissionDateTime(
                                                submission.reviewed_at,
                                            )}
                                        </dd>
                                    </div>
                                )}
                                {submission.completed_at && (
                                    <div className="flex justify-between gap-2">
                                        <dt className="text-slate-500">
                                            Selesai
                                        </dt>
                                        <dd className="text-right font-medium text-emerald-700">
                                            {formatSubmissionDateTime(
                                                submission.completed_at,
                                            )}
                                        </dd>
                                    </div>
                                )}
                            </dl>
                        </section>

                        <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                            <div className="flex items-center gap-2 border-b border-slate-100 pb-3">
                                <History className="h-4 w-4 text-[#2750B4]" />
                                <h2 className="text-sm font-bold text-[#0F1D3D]">
                                    Riwayat Status Pengajuan
                                </h2>
                            </div>

                            {histories.length === 0 ? (
                                <p className="mt-4 text-xs text-slate-500 italic">
                                    Belum ada catatan riwayat perubahan status.
                                </p>
                            ) : (
                                <ol className="mt-4 space-y-4 border-l-2 border-slate-200 pl-4">
                                    {histories.map((item) => (
                                        <li
                                            key={item.id}
                                            className="relative space-y-1"
                                        >
                                            <span
                                                aria-hidden="true"
                                                className="absolute top-1.5 -left-[21px] h-2.5 w-2.5 rounded-full border-2 border-white bg-[#2750B4] ring-1 ring-[#2750B4]/30"
                                            />
                                            <div className="flex flex-wrap items-center justify-between gap-1">
                                                <p className="text-xs font-bold text-[#0F1D3D]">
                                                    {item.to_status_label}
                                                </p>
                                                <span className="text-[10px] font-medium text-slate-500">
                                                    {item.actor_label}
                                                </span>
                                            </div>
                                            {item.from_status_label && (
                                                <p className="text-[11px] text-slate-500">
                                                    Dari:{' '}
                                                    {item.from_status_label}
                                                </p>
                                            )}
                                            {item.note && (
                                                <p className="text-xs leading-relaxed text-slate-700">
                                                    {item.note}
                                                </p>
                                            )}
                                            <p className="text-[11px] text-slate-400">
                                                {formatSubmissionDateTime(
                                                    item.created_at,
                                                )}
                                            </p>
                                        </li>
                                    ))}
                                </ol>
                            )}
                        </section>
                    </aside>
                </div>
            </div>

            {/* Dialog Konfirmasi Kirim Ulang */}
            <Dialog
                open={confirmResubmitOpen}
                onOpenChange={setConfirmResubmitOpen}
            >
                <DialogContent className="border-slate-200 bg-white font-['Poppins',sans-serif] sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2 text-base font-bold text-[#0F1D3D]">
                            <RefreshCw className="h-5 w-5 text-[#2750B4]" />
                            Konfirmasi Kirim Ulang Perbaikan
                        </DialogTitle>
                        <DialogDescription className="text-xs leading-relaxed text-slate-600">
                            Pengajuan akan dikirim kembali kepada petugas desa
                            dengan status Diajukan Ulang.
                        </DialogDescription>
                    </DialogHeader>

                    <div className="space-y-2 rounded-lg border border-slate-200 bg-[#F7F8FA] p-3.5 text-xs">
                        <p>
                            <span className="text-slate-500">Nomor:</span>{' '}
                            <span className="font-mono font-bold text-[#0F1D3D]">
                                {submission.submission_number}
                            </span>
                        </p>
                        <p>
                            <span className="text-slate-500">
                                Dokumen Diganti:
                            </span>{' '}
                            <span className="font-semibold text-[#1B2434]">
                                {replacementList.length} berkas
                            </span>
                        </p>
                        <p>
                            <span className="text-slate-500">
                                Dokumen Baru Ditambah:
                            </span>{' '}
                            <span className="font-semibold text-[#1B2434]">
                                {newDocuments.length} berkas
                            </span>
                        </p>
                        <p>
                            <span className="text-slate-500">
                                Total Dokumen Akhir:
                            </span>{' '}
                            <span className="font-semibold text-[#2750B4]">
                                {totalAfterResubmit} berkas
                            </span>
                        </p>
                    </div>

                    <DialogFooter className="gap-2 sm:gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            disabled={resubmitForm.processing}
                            onClick={() => setConfirmResubmitOpen(false)}
                            className="text-xs"
                        >
                            Periksa Lagi
                        </Button>
                        <Button
                            type="button"
                            disabled={resubmitForm.processing}
                            onClick={handleConfirmedResubmit}
                            className="bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E3F91]"
                        >
                            {resubmitForm.processing ? (
                                <>
                                    <Loader2 className="h-3.5 w-3.5 animate-spin" />
                                    Mengirim Ulang...
                                </>
                            ) : (
                                'Ya, Kirim Ulang'
                            )}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}
