import { router } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    Download,
    FileText,
    Loader2,
    X,
} from 'lucide-react';
import { useState, type FormEvent } from 'react';
import InputError from '@/components/input-error';
import {
    DocumentVerificationBadge,
    formatSubmissionDateTime,
    formatSubmissionFileSize,
} from '@/components/resident/submission-status-badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';
import { verifyDocument as verifySubmissionDocument } from '@/routes/admin/submissions';
import type { AdminSubmissionDocument } from '@/types';

interface SubmissionDocumentReviewProps {
    submissionId: number;
    documents: AdminSubmissionDocument[];
    canVerify: boolean;
}

interface DocumentRowState {
    mode: 'idle' | 'revision';
    revisionNote: string;
    submitting: boolean;
    error: string | null;
}

const MAX_REVISION_NOTE_LENGTH = 1000;

export function SubmissionDocumentReview({
    submissionId,
    documents,
    canVerify,
}: SubmissionDocumentReviewProps) {
    const [rowStates, setRowStates] = useState<
        Record<number, DocumentRowState>
    >({});

    const getRowState = (doc: AdminSubmissionDocument): DocumentRowState =>
        rowStates[doc.id] ?? {
            mode: 'idle',
            revisionNote: doc.revision_note ?? '',
            submitting: false,
            error: null,
        };

    const updateRowState = (
        doc: AdminSubmissionDocument,
        patch: Partial<DocumentRowState>,
    ) => {
        setRowStates((prev) => {
            const current = prev[doc.id] ?? {
                mode: 'idle',
                revisionNote: doc.revision_note ?? '',
                submitting: false,
                error: null,
            };

            return {
                ...prev,
                [doc.id]: {
                    ...current,
                    ...patch,
                },
            };
        });
    };

    const handleAcceptDocument = (doc: AdminSubmissionDocument) => {
        const current = getRowState(doc);

        if (!canVerify || current.submitting) {
            return;
        }

        updateRowState(doc, { submitting: true, error: null });

        router.patch(
            verifySubmissionDocument.url([submissionId, doc.id]),
            {
                verification_status: 'accepted',
            },
            {
                preserveScroll: true,
                onError: (errors) => {
                    const msg =
                        errors.revision_note ??
                        errors.verification_status ??
                        errors.status ??
                        errors.document ??
                        'Gagal memperbarui status verifikasi dokumen.';
                    updateRowState(doc, { submitting: false, error: msg });
                },
                onSuccess: () => {
                    updateRowState(doc, {
                        mode: 'idle',
                        revisionNote: '',
                        submitting: false,
                        error: null,
                    });
                },
                onFinish: () => {
                    updateRowState(doc, { submitting: false });
                },
            },
        );
    };

    const handleOpenRevisionInput = (doc: AdminSubmissionDocument) => {
        updateRowState(doc, {
            mode: 'revision',
            revisionNote: doc.revision_note ?? '',
            error: null,
        });
    };

    const handleSubmitRevision = (
        event: FormEvent<HTMLFormElement>,
        doc: AdminSubmissionDocument,
    ) => {
        event.preventDefault();
        const current = getRowState(doc);

        if (!canVerify || current.submitting) {
            return;
        }

        const trimmedNote = current.revisionNote.trim();

        if (trimmedNote === '') {
            updateRowState(doc, {
                error: 'Instruksi perbaikan dokumen wajib diisi.',
            });

            return;
        }

        if (trimmedNote.length > MAX_REVISION_NOTE_LENGTH) {
            updateRowState(doc, {
                error: 'Instruksi perbaikan dokumen maksimal 1.000 karakter.',
            });

            return;
        }

        updateRowState(doc, { submitting: true, error: null });

        router.patch(
            verifySubmissionDocument.url([submissionId, doc.id]),
            {
                verification_status: 'revision_needed',
                revision_note: trimmedNote,
            },
            {
                preserveScroll: true,
                onError: (errors) => {
                    const msg =
                        errors.revision_note ??
                        errors.verification_status ??
                        errors.status ??
                        errors.document ??
                        'Gagal menyimpan permintaan perbaikan dokumen.';
                    updateRowState(doc, { submitting: false, error: msg });
                },
                onSuccess: () => {
                    updateRowState(doc, {
                        mode: 'idle',
                        revisionNote: trimmedNote,
                        submitting: false,
                        error: null,
                    });
                },
                onFinish: () => {
                    updateRowState(doc, { submitting: false });
                },
            },
        );
    };

    return (
        <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
            <div className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <div className="flex items-center gap-2">
                    <FileText className="h-4 w-4 text-[#2750B4]" />
                    <h2 className="text-base font-bold text-[#0F1D3D]">
                        Dokumen Persyaratan ({documents.length})
                    </h2>
                </div>
                {!canVerify && documents.length > 0 && (
                    <span className="text-[11px] font-medium text-slate-500">
                        Verifikasi dokumen aktif pada status Sedang Diperiksa
                    </span>
                )}
            </div>

            {documents.length === 0 ? (
                <p className="mt-4 text-xs text-slate-500 italic">
                    Tidak ada dokumen yang dilampirkan pada pengajuan ini.
                </p>
            ) : (
                <ul className="mt-4 space-y-4">
                    {documents.map((doc) => {
                        const state = getRowState(doc);

                        return (
                            <li
                                key={doc.id}
                                className={cn(
                                    'rounded-xl border p-4 transition-colors',
                                    doc.verification_status ===
                                        'revision_needed'
                                        ? 'border-amber-300 bg-amber-50/40'
                                        : 'border-slate-200 bg-[#F7F8FA]',
                                )}
                            >
                                <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                    <div className="min-w-0 space-y-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <p className="text-sm font-bold text-[#0F1D3D]">
                                                {doc.document_label}
                                            </p>
                                            <DocumentVerificationBadge
                                                status={doc.verification_status}
                                                label={
                                                    doc.verification_status_label
                                                }
                                            />
                                        </div>

                                        <p className="truncate text-xs text-slate-600">
                                            Berkas asli:{' '}
                                            <span className="font-medium text-[#1B2434]">
                                                {doc.original_name}
                                            </span>{' '}
                                            •{' '}
                                            {formatSubmissionFileSize(
                                                doc.file_size,
                                            )}
                                        </p>

                                        <p className="text-[11px] text-slate-500">
                                            Diunggah:{' '}
                                            {formatSubmissionDateTime(
                                                doc.created_at,
                                            )}
                                            {doc.verified_at && (
                                                <>
                                                    {' '}
                                                    • Diverifikasi:{' '}
                                                    {formatSubmissionDateTime(
                                                        doc.verified_at,
                                                    )}
                                                    {doc.verifier
                                                        ? ` oleh ${doc.verifier.name}`
                                                        : ''}
                                                </>
                                            )}
                                        </p>
                                    </div>

                                    <a
                                        href={doc.download_url}
                                        className="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-md border border-[#2750B4]/35 bg-white px-3 py-1.5 text-xs font-semibold text-[#2750B4] transition-colors hover:bg-[#EAF0FF] hover:text-[#1E3F91]"
                                    >
                                        <Download className="h-3.5 w-3.5" />
                                        Unduh Privat
                                    </a>
                                </div>

                                {doc.revision_note &&
                                    state.mode !== 'revision' && (
                                        <div className="mt-3 rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-900">
                                            <span className="font-semibold">
                                                Instruksi Perbaikan Warga:
                                            </span>{' '}
                                            {doc.revision_note}
                                        </div>
                                    )}

                                {canVerify && (
                                    <div className="mt-3 border-t border-slate-200/80 pt-3">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                disabled={state.submitting}
                                                onClick={() =>
                                                    handleAcceptDocument(doc)
                                                }
                                                className="h-8 border-emerald-200 bg-white text-xs font-semibold text-emerald-700 hover:bg-emerald-50"
                                            >
                                                {state.submitting &&
                                                state.mode === 'idle' ? (
                                                    <Loader2 className="h-3.5 w-3.5 animate-spin" />
                                                ) : (
                                                    <CheckCircle2 className="h-3.5 w-3.5" />
                                                )}
                                                Terima Dokumen
                                            </Button>

                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                disabled={state.submitting}
                                                onClick={() =>
                                                    handleOpenRevisionInput(doc)
                                                }
                                                className="h-8 border-amber-300 bg-white text-xs font-semibold text-amber-800 hover:bg-amber-50"
                                            >
                                                <AlertTriangle className="h-3.5 w-3.5" />
                                                Minta Perbaikan
                                            </Button>
                                        </div>

                                        {state.mode === 'revision' && (
                                            <form
                                                onSubmit={(e) =>
                                                    handleSubmitRevision(e, doc)
                                                }
                                                className="mt-3 space-y-2 rounded-lg border border-amber-200 bg-white p-3"
                                            >
                                                <div className="flex items-center justify-between gap-2">
                                                    <Label
                                                        htmlFor={`doc-rev-${doc.id}`}
                                                        className="text-xs font-semibold text-[#0F1D3D]"
                                                    >
                                                        Instruksi Perbaikan
                                                        untuk Warga{' '}
                                                        <span className="text-red-600">
                                                            *
                                                        </span>
                                                    </Label>
                                                    <span className="text-[11px] text-slate-400">
                                                        {
                                                            state.revisionNote
                                                                .length
                                                        }{' '}
                                                        /{' '}
                                                        {
                                                            MAX_REVISION_NOTE_LENGTH
                                                        }
                                                    </span>
                                                </div>

                                                <Textarea
                                                    id={`doc-rev-${doc.id}`}
                                                    rows={2}
                                                    required
                                                    maxLength={
                                                        MAX_REVISION_NOTE_LENGTH
                                                    }
                                                    disabled={state.submitting}
                                                    value={state.revisionNote}
                                                    onChange={(e) =>
                                                        updateRowState(doc, {
                                                            revisionNote:
                                                                e.target.value,
                                                            error: null,
                                                        })
                                                    }
                                                    placeholder="Tuliskan instruksi perbaikan yang jelas dan sopan untuk pemohon..."
                                                    className="text-xs"
                                                />

                                                <div className="flex flex-wrap justify-end gap-2">
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="ghost"
                                                        disabled={
                                                            state.submitting
                                                        }
                                                        onClick={() =>
                                                            updateRowState(
                                                                doc,
                                                                {
                                                                    mode: 'idle',
                                                                    error: null,
                                                                },
                                                            )
                                                        }
                                                        className="h-8 text-xs"
                                                    >
                                                        <X className="h-3.5 w-3.5" />
                                                        Batal
                                                    </Button>
                                                    <Button
                                                        type="submit"
                                                        size="sm"
                                                        disabled={
                                                            state.submitting
                                                        }
                                                        className="h-8 bg-amber-600 text-xs font-semibold text-white hover:bg-amber-700"
                                                    >
                                                        {state.submitting ? (
                                                            <>
                                                                <Loader2 className="h-3.5 w-3.5 animate-spin" />
                                                                Menyimpan...
                                                            </>
                                                        ) : (
                                                            'Simpan Instruksi Perbaikan'
                                                        )}
                                                    </Button>
                                                </div>
                                            </form>
                                        )}

                                        <InputError
                                            message={state.error ?? undefined}
                                            className="mt-2"
                                        />
                                    </div>
                                )}
                            </li>
                        );
                    })}
                </ul>
            )}
        </section>
    );
}
