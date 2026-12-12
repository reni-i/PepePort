import { Head, Link, router, setLayoutProps } from '@inertiajs/react';
import {
    AlertTriangle,
    Archive,
    ArrowLeft,
    BadgeCheck,
    CheckCircle2,
    Clock,
    FileSearch,
    Loader2,
    User,
    XCircle,
} from 'lucide-react';
import { useState, type FormEvent } from 'react';
import {
    SubmissionDecisionDialog,
    type AdminDecisionTarget,
} from '@/components/admin/submissions/submission-decision-dialog';
import { SubmissionDocumentReview } from '@/components/admin/submissions/submission-document-review';
import { SubmissionInternalNotes } from '@/components/admin/submissions/submission-internal-notes';
import { SubmissionReviewTimeline } from '@/components/admin/submissions/submission-review-timeline';
import InputError from '@/components/input-error';
import {
    formatSubmissionDateTime,
    SubmissionStatusBadge,
} from '@/components/resident/submission-status-badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    destroy as submissionsDestroy,
    index as submissionsIndex,
    show as submissionsShow,
    startReview as submissionsStartReview,
} from '@/routes/admin/submissions';
import type {
    AdminSubmissionDetail,
    AdminSubmissionDocument,
    AdminSubmissionHistory,
    DocumentStatusOption,
} from '@/types';

interface AdminSubmissionsShowProps {
    submission: AdminSubmissionDetail;
    documents: AdminSubmissionDocument[];
    histories: AdminSubmissionHistory[];
    documentStatusOptions: DocumentStatusOption[];
}

export default function AdminSubmissionsShow({
    submission,
    documents,
    histories,
}: AdminSubmissionsShowProps) {
    setLayoutProps({
        breadcrumbs: [
            {
                title: 'Dashboard Admin',
                href: adminDashboard(),
            },
            {
                title: 'Pengajuan Warga',
                href: submissionsIndex(),
            },
            {
                title: submission.submission_number,
                href: submissionsShow(submission.id),
            },
        ],
    });

    const [startReviewDialogOpen, setStartReviewDialogOpen] = useState(false);
    const [startReviewPublicNote, setStartReviewPublicNote] = useState('');
    const [startReviewProcessing, setStartReviewProcessing] = useState(false);
    const [startReviewError, setStartReviewError] = useState<string | null>(
        null,
    );

    const [decisionTarget, setDecisionTarget] =
        useState<AdminDecisionTarget | null>(null);

    const [archiveDialogOpen, setArchiveDialogOpen] = useState(false);
    const [archiveProcessing, setArchiveProcessing] = useState(false);

    const allowedTransitionValues = new Set(
        submission.allowed_transitions.map((t) => t.value),
    );

    const canStartReview =
        !submission.is_terminal && allowedTransitionValues.has('under_review');
    const canRequestRevision =
        !submission.is_terminal &&
        allowedTransitionValues.has('revision_requested');
    const canApprove =
        !submission.is_terminal && allowedTransitionValues.has('approved');
    const canReject =
        !submission.is_terminal && allowedTransitionValues.has('rejected');
    const canComplete =
        !submission.is_terminal && allowedTransitionValues.has('completed');
    const canVerifyDocuments =
        !submission.is_terminal && submission.status === 'under_review';

    const checkedRequirements = Array.isArray(
        submission.form_payload?.checked_requirements,
    )
        ? submission.form_payload.checked_requirements.filter(
              (item): item is string => typeof item === 'string',
          )
        : [];

    const handleConfirmStartReview = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (!canStartReview || startReviewProcessing) {
            return;
        }

        const trimmedNote = startReviewPublicNote.trim();

        setStartReviewProcessing(true);
        setStartReviewError(null);

        router.post(
            submissionsStartReview.url(submission.id),
            trimmedNote !== '' ? { public_note: trimmedNote } : {},
            {
                preserveScroll: true,
                onError: (errors) => {
                    setStartReviewError(
                        errors.public_note ??
                            errors.status ??
                            errors.submission ??
                            'Gagal memulai pemeriksaan pengajuan.',
                    );
                    setStartReviewProcessing(false);
                },
                onSuccess: () => {
                    setStartReviewProcessing(false);
                    setStartReviewPublicNote('');
                    setStartReviewDialogOpen(false);
                },
                onFinish: () => {
                    setStartReviewProcessing(false);
                },
            },
        );
    };

    const handleConfirmArchive = () => {
        if (archiveProcessing) {
            return;
        }

        setArchiveProcessing(true);

        router.delete(submissionsDestroy.url(submission.id), {
            onFinish: () => {
                setArchiveProcessing(false);
            },
        });
    };

    return (
        <>
            <Head title={`Review ${submission.submission_number}`} />

            <div className="space-y-6">
                {/* Header & Aksi Workflow */}
                <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
                    <div className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div className="space-y-2">
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="rounded-md bg-[#F7F8FA] px-2.5 py-1 font-mono text-xs font-bold text-[#0F1D3D] ring-1 ring-slate-200">
                                    {submission.submission_number}
                                </span>
                                <SubmissionStatusBadge
                                    status={submission.status}
                                    label={submission.status_label}
                                />
                                {submission.is_terminal && (
                                    <span className="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">
                                        Status Final
                                    </span>
                                )}
                            </div>

                            <h1 className="text-xl font-bold tracking-tight text-[#0F1D3D] sm:text-2xl">
                                {submission.service_title_snapshot}
                            </h1>
                            <p className="text-xs text-slate-600 sm:text-sm">
                                Pemohon:{' '}
                                <span className="font-semibold text-[#1B2434]">
                                    {submission.applicant_name}
                                </span>{' '}
                                • Kategori:{' '}
                                <span className="font-medium text-[#1B2434]">
                                    {submission.service_category_snapshot}
                                </span>
                            </p>
                        </div>

                        <div className="flex shrink-0 flex-wrap items-center gap-2">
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

                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => setArchiveDialogOpen(true)}
                                className="border-rose-200 bg-white text-xs font-semibold text-rose-700 hover:bg-rose-50"
                            >
                                <Archive className="h-3.5 w-3.5" />
                                Arsipkan
                            </Button>
                        </div>
                    </div>

                    {/* Panel Tombol Transisi Workflow */}
                    <div className="mt-5 border-t border-slate-200 pt-4">
                        <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div className="text-xs text-slate-600">
                                {canStartReview && (
                                    <span>
                                        {submission.status === 'resubmitted'
                                            ? 'Warga telah mengirim ulang perbaikan. Mulai pemeriksaan ulang untuk memverifikasi berkas.'
                                            : 'Pengajuan baru menunggu diperiksa oleh petugas.'}
                                    </span>
                                )}
                                {submission.status === 'under_review' && (
                                    <span>
                                        Verifikasi dokumen persyaratan terlebih
                                        dahulu, lalu tetapkan keputusan review.
                                    </span>
                                )}
                                {submission.status === 'revision_requested' && (
                                    <span>
                                        Menunggu warga mengirimkan perbaikan
                                        data atau dokumen.
                                    </span>
                                )}
                                {submission.status === 'approved' && (
                                    <span>
                                        Pengajuan telah disetujui dan siap
                                        ditandai selesai setelah layanan
                                        diserahkan.
                                    </span>
                                )}
                                {submission.is_terminal && (
                                    <span>
                                        Pengajuan telah mencapai status final (
                                        {submission.status_label}) dan tidak
                                        memiliki transisi lanjutan.
                                    </span>
                                )}
                            </div>

                            <div className="flex flex-wrap items-center gap-2">
                                {canStartReview && (
                                    <Button
                                        type="button"
                                        size="sm"
                                        onClick={() => {
                                            setStartReviewPublicNote('');
                                            setStartReviewError(null);
                                            setStartReviewDialogOpen(true);
                                        }}
                                        className="bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E3F91]"
                                    >
                                        <FileSearch className="h-3.5 w-3.5" />
                                        {submission.status === 'resubmitted'
                                            ? 'Mulai Pemeriksaan Ulang'
                                            : 'Mulai Pemeriksaan'}
                                    </Button>
                                )}

                                {canRequestRevision && (
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        onClick={() =>
                                            setDecisionTarget(
                                                'revision_requested',
                                            )
                                        }
                                        className="border-amber-300 bg-amber-50 text-xs font-semibold text-amber-800 hover:bg-amber-100"
                                    >
                                        <AlertTriangle className="h-3.5 w-3.5" />
                                        Minta Revisi
                                    </Button>
                                )}

                                {canApprove && (
                                    <Button
                                        type="button"
                                        size="sm"
                                        onClick={() =>
                                            setDecisionTarget('approved')
                                        }
                                        className="bg-emerald-600 text-xs font-semibold text-white hover:bg-emerald-700"
                                    >
                                        <CheckCircle2 className="h-3.5 w-3.5" />
                                        Setujui
                                    </Button>
                                )}

                                {canReject && (
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        onClick={() =>
                                            setDecisionTarget('rejected')
                                        }
                                        className="border-red-300 bg-red-50 text-xs font-semibold text-red-700 hover:bg-red-100"
                                    >
                                        <XCircle className="h-3.5 w-3.5" />
                                        Tolak
                                    </Button>
                                )}

                                {canComplete && (
                                    <Button
                                        type="button"
                                        size="sm"
                                        onClick={() =>
                                            setDecisionTarget('completed')
                                        }
                                        className="bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E3F91]"
                                    >
                                        <BadgeCheck className="h-3.5 w-3.5" />
                                        Selesaikan Layanan
                                    </Button>
                                )}
                            </div>
                        </div>
                    </div>
                </section>

                <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                    {/* Kolom Utama Kiri: Ringkasan Pemohon, Dokumen, & Snapshot */}
                    <div className="space-y-6 lg:col-span-8">
                        {/* Data Pemohon & Keperluan */}
                        <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
                            <div className="flex items-center gap-2 border-b border-slate-100 pb-3">
                                <User className="h-4 w-4 text-[#2750B4]" />
                                <h2 className="text-base font-bold text-[#0F1D3D]">
                                    Informasi Pemohon &amp; Pengajuan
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
                                        Nomor Telepon / WhatsApp
                                    </dt>
                                    <dd className="mt-1 font-medium text-[#1B2434]">
                                        {submission.applicant_phone}
                                    </dd>
                                </div>

                                <div>
                                    <dt className="font-semibold text-slate-500 uppercase">
                                        Akun Portal Warga
                                    </dt>
                                    <dd className="mt-1 text-[#1B2434]">
                                        {submission.applicant
                                            ? `${submission.applicant.name} (${submission.applicant.email ?? '-'})`
                                            : 'Akun warga telah dihapus (arsip dipertahankan)'}
                                    </dd>
                                </div>

                                <div>
                                    <dt className="font-semibold text-slate-500 uppercase">
                                        Tanggal Pengajuan
                                    </dt>
                                    <dd className="mt-1 text-[#1B2434]">
                                        {formatSubmissionDateTime(
                                            submission.submitted_at,
                                        )}
                                    </dd>
                                </div>

                                <div className="sm:col-span-2">
                                    <dt className="font-semibold text-slate-500 uppercase">
                                        Alamat Pemohon
                                    </dt>
                                    <dd className="mt-1 leading-relaxed text-[#1B2434]">
                                        {submission.applicant_address}
                                    </dd>
                                </div>

                                <div className="sm:col-span-2">
                                    <dt className="font-semibold text-slate-500 uppercase">
                                        Keperluan / Tujuan Pengajuan
                                    </dt>
                                    <dd className="mt-1 leading-relaxed text-[#1B2434]">
                                        {submission.purpose_notes ?? (
                                            <span className="text-slate-400 italic">
                                                Tidak ada keterangan tambahan.
                                            </span>
                                        )}
                                    </dd>
                                </div>

                                {checkedRequirements.length > 0 && (
                                    <div className="sm:col-span-2">
                                        <dt className="font-semibold text-slate-500 uppercase">
                                            Persyaratan Ditandai Siap oleh Warga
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

                        {/* Verifikasi Dokumen */}
                        <SubmissionDocumentReview
                            submissionId={submission.id}
                            documents={documents}
                            canVerify={canVerifyDocuments}
                        />

                        {/* Snapshot Layanan */}
                        <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
                            <h2 className="border-b border-slate-100 pb-3 text-base font-bold text-[#0F1D3D]">
                                Snapshot Persyaratan &amp; Prosedur Layanan
                            </h2>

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
                                            Tidak ada langkah prosedur.
                                        </p>
                                    )}
                                </div>
                            </div>
                        </section>
                    </div>

                    {/* Kolom Samping Kanan: Waktu, Catatan Internal, & Timeline */}
                    <aside className="space-y-6 lg:col-span-4">
                        <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                            <div className="flex items-center gap-2 border-b border-slate-100 pb-3">
                                <Clock className="h-4 w-4 text-[#2750B4]" />
                                <h2 className="text-sm font-bold text-[#0F1D3D]">
                                    Informasi Pemeriksaan
                                </h2>
                            </div>

                            <dl className="mt-4 space-y-3 text-xs">
                                <div className="flex justify-between gap-2">
                                    <dt className="text-slate-500">
                                        Petugas Pemeriksa
                                    </dt>
                                    <dd className="text-right font-medium text-[#1B2434]">
                                        {submission.reviewer?.name ??
                                            'Belum ditugaskan'}
                                    </dd>
                                </div>
                                <div className="flex justify-between gap-2">
                                    <dt className="text-slate-500">Diajukan</dt>
                                    <dd className="text-right font-medium text-[#1B2434]">
                                        {formatSubmissionDateTime(
                                            submission.submitted_at,
                                        )}
                                    </dd>
                                </div>
                                <div className="flex justify-between gap-2">
                                    <dt className="text-slate-500">
                                        Terakhir Diperiksa
                                    </dt>
                                    <dd className="text-right font-medium text-[#1B2434]">
                                        {formatSubmissionDateTime(
                                            submission.reviewed_at,
                                        )}
                                    </dd>
                                </div>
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

                        {/* Panel Khusus Catatan Internal Admin */}
                        <SubmissionInternalNotes
                            submissionId={submission.id}
                            initialNotes={submission.admin_notes}
                        />

                        {/* Timeline Riwayat Pengajuan */}
                        <SubmissionReviewTimeline histories={histories} />
                    </aside>
                </div>
            </div>

            {/* Dialog Mulai Pemeriksaan */}
            <Dialog
                open={startReviewDialogOpen}
                onOpenChange={(open) => {
                    if (!open && !startReviewProcessing) {
                        setStartReviewDialogOpen(false);
                    }
                }}
            >
                <DialogContent className="border-slate-200 bg-white font-['Poppins',sans-serif] sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2 text-base font-bold text-[#0F1D3D]">
                            <FileSearch className="h-5 w-5 text-[#2750B4]" />
                            {submission.status === 'resubmitted'
                                ? 'Mulai Pemeriksaan Ulang'
                                : 'Mulai Pemeriksaan Pengajuan'}
                        </DialogTitle>
                        <DialogDescription className="text-xs leading-relaxed text-slate-600">
                            Status akan berubah menjadi Sedang Diperiksa
                            sehingga Anda dapat memverifikasi dokumen dan
                            menetapkan keputusan.
                        </DialogDescription>
                    </DialogHeader>

                    <form
                        onSubmit={handleConfirmStartReview}
                        className="space-y-4"
                    >
                        <div className="space-y-1.5">
                            <Label
                                htmlFor="start_review_public_note"
                                className="text-xs font-semibold text-[#1B2434]"
                            >
                                Pesan untuk Pemohon (Opsional — Tampil di
                                Riwayat Warga)
                            </Label>
                            <Textarea
                                id="start_review_public_note"
                                rows={3}
                                maxLength={2000}
                                disabled={startReviewProcessing}
                                value={startReviewPublicNote}
                                onChange={(e) =>
                                    setStartReviewPublicNote(e.target.value)
                                }
                                placeholder="Kosongkan untuk pesan standar sistem: Pemeriksaan pengajuan dimulai oleh petugas desa."
                                className="text-xs"
                            />
                            <InputError
                                message={startReviewError ?? undefined}
                            />
                        </div>

                        <DialogFooter className="gap-2 sm:gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                disabled={startReviewProcessing}
                                onClick={() => setStartReviewDialogOpen(false)}
                                className="text-xs"
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                disabled={startReviewProcessing}
                                className="bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E3F91]"
                            >
                                {startReviewProcessing ? (
                                    <>
                                        <Loader2 className="h-3.5 w-3.5 animate-spin" />
                                        Memulai...
                                    </>
                                ) : (
                                    'Ya, Mulai Pemeriksaan'
                                )}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Dialog Keputusan Review */}
            <SubmissionDecisionDialog
                submissionId={submission.id}
                submissionNumber={submission.submission_number}
                decision={decisionTarget}
                documents={documents}
                initialInternalNotes={submission.admin_notes}
                onClose={() => setDecisionTarget(null)}
            />

            {/* Dialog Konfirmasi Arsipkan (Soft Delete) */}
            <Dialog
                open={archiveDialogOpen}
                onOpenChange={(open) => {
                    if (!open && !archiveProcessing) {
                        setArchiveDialogOpen(false);
                    }
                }}
            >
                <DialogContent className="border-slate-200 bg-white font-['Poppins',sans-serif] sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2 text-base font-bold text-[#0F1D3D]">
                            <Archive className="h-5 w-5 text-rose-600" />
                            Arsipkan Pengajuan Layanan
                        </DialogTitle>
                        <DialogDescription className="text-xs leading-relaxed text-slate-600">
                            Pindahkan pengajuan{' '}
                            <span className="font-mono font-bold text-[#0F1D3D]">
                                {submission.submission_number}
                            </span>{' '}
                            ke arsip terhapus? Dokumen privat dan riwayat tetap
                            dipertahankan dan dapat dipulihkan kapan saja.
                        </DialogDescription>
                    </DialogHeader>

                    <DialogFooter className="gap-2 sm:gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            disabled={archiveProcessing}
                            onClick={() => setArchiveDialogOpen(false)}
                            className="text-xs"
                        >
                            Batal
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            disabled={archiveProcessing}
                            onClick={handleConfirmArchive}
                            className="text-xs font-semibold"
                        >
                            {archiveProcessing ? (
                                <>
                                    <Loader2 className="h-3.5 w-3.5 animate-spin" />
                                    Mengarsipkan...
                                </>
                            ) : (
                                'Ya, Arsipkan'
                            )}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}
