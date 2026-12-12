import { router } from '@inertiajs/react';
import {
    AlertTriangle,
    BadgeCheck,
    CheckCircle2,
    Loader2,
    Lock,
    MessageSquare,
    XCircle,
} from 'lucide-react';
import { useEffect, useState, type FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import { decide as decideSubmission } from '@/routes/admin/submissions';
import type { AdminSubmissionDocument } from '@/types';

export type AdminDecisionTarget =
    | 'revision_requested'
    | 'approved'
    | 'rejected'
    | 'completed';

interface SubmissionDecisionDialogProps {
    submissionId: number;
    submissionNumber: string;
    decision: AdminDecisionTarget | null;
    documents: AdminSubmissionDocument[];
    initialInternalNotes: string | null;
    onClose: () => void;
}

const MAX_PUBLIC_NOTE = 2000;
const MAX_INTERNAL_NOTE = 4000;

function getDecisionMeta(decision: AdminDecisionTarget | null) {
    switch (decision) {
        case 'revision_requested':
            return {
                title: 'Minta Perbaikan ke Pemohon',
                description:
                    'Status pengajuan akan berubah menjadi Perlu Perbaikan. Instruksi perbaikan dokumen (bila ada) dan pesan resmi Anda akan diteruskan kepada warga.',
                confirmLabel: 'Kirim Permintaan Perbaikan',
                buttonClass: 'bg-amber-600 text-white hover:bg-amber-700',
                publicLabel: 'Pesan untuk Pemohon (Tampil di Riwayat Warga)',
                publicPlaceholder:
                    'Opsional jika sudah ada dokumen bertanda Perlu Perbaikan, atau tulis ringkasan perbaikan untuk warga...',
                publicRequired: false,
                icon: AlertTriangle,
                iconClass: 'text-amber-600',
            };
        case 'approved':
            return {
                title: 'Setujui Pengajuan Layanan',
                description:
                    'Pengajuan akan berstatus Disetujui. Seluruh dokumen terlampir harus sudah berstatus Diterima.',
                confirmLabel: 'Ya, Setujui Pengajuan',
                buttonClass: 'bg-emerald-600 text-white hover:bg-emerald-700',
                publicLabel:
                    'Pesan untuk Pemohon (Opsional — Tampil di Riwayat Warga)',
                publicPlaceholder:
                    'Contoh: Pengajuan disetujui. Surat sedang disiapkan dan akan diinformasikan saat selesai.',
                publicRequired: false,
                icon: CheckCircle2,
                iconClass: 'text-emerald-600',
            };
        case 'rejected':
            return {
                title: 'Tolak Pengajuan Layanan',
                description:
                    'Status Ditolak bersifat final dan tidak dapat dilanjutkan kembali. Alasan penolakan wajib diisi untuk warga.',
                confirmLabel: 'Ya, Tolak Pengajuan',
                buttonClass: 'bg-red-600 text-white hover:bg-red-700',
                publicLabel:
                    'Alasan Penolakan untuk Pemohon (Wajib — Tampil di Riwayat Warga)',
                publicPlaceholder:
                    'Tuliskan alasan penolakan yang jelas, objektif, dan sopan untuk dibaca pemohon...',
                publicRequired: true,
                icon: XCircle,
                iconClass: 'text-red-600',
            };
        case 'completed':
            return {
                title: 'Selesaikan Layanan Pengajuan',
                description:
                    'Konfirmasi penyelesaian akhir layanan. Status Selesai bersifat final.',
                confirmLabel: 'Ya, Tandai Selesai',
                buttonClass: 'bg-[#2750B4] text-white hover:bg-[#1E3F91]',
                publicLabel:
                    'Pesan Penyelesaian untuk Pemohon (Opsional — Tampil di Riwayat Warga)',
                publicPlaceholder:
                    'Contoh: Layanan telah selesai diproses dan dokumen resmi telah diterbitkan.',
                publicRequired: false,
                icon: BadgeCheck,
                iconClass: 'text-[#2750B4]',
            };
        default:
            return null;
    }
}

export function SubmissionDecisionDialog({
    submissionId,
    submissionNumber,
    decision,
    documents,
    initialInternalNotes,
    onClose,
}: SubmissionDecisionDialogProps) {
    const [publicNote, setPublicNote] = useState('');
    const [updateInternal, setUpdateInternal] = useState(false);
    const [internalNotes, setInternalNotes] = useState('');
    const [processing, setProcessing] = useState(false);
    const [errors, setErrors] = useState<Record<string, string | undefined>>(
        {},
    );

    useEffect(() => {
        if (decision !== null) {
            setPublicNote('');
            setUpdateInternal(false);
            setInternalNotes(initialInternalNotes ?? '');
            setErrors({});
        }
    }, [decision, initialInternalNotes]);

    const meta = getDecisionMeta(decision);

    if (decision === null || meta === null) {
        return null;
    }

    const Icon = meta.icon;

    const revisionDocs = documents.filter(
        (doc) => doc.verification_status === 'revision_needed',
    );
    const unacceptedDocs = documents.filter(
        (doc) => doc.verification_status !== 'accepted',
    );

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (processing) {
            return;
        }

        const trimmedPublic = publicNote.trim();

        if (decision === 'rejected' && trimmedPublic === '') {
            setErrors({
                public_note: 'Alasan penolakan untuk pemohon wajib diisi.',
            });

            return;
        }

        if (
            decision === 'revision_requested' &&
            revisionDocs.length === 0 &&
            trimmedPublic === ''
        ) {
            setErrors({
                public_note:
                    'Sertakan pesan perbaikan untuk pemohon atau tandai minimal satu dokumen Perlu Perbaikan.',
            });

            return;
        }

        setProcessing(true);
        setErrors({});

        router.post(
            decideSubmission.url(submissionId),
            {
                decision,
                ...(trimmedPublic !== '' ? { public_note: trimmedPublic } : {}),
                ...(updateInternal
                    ? { internal_notes: internalNotes.trim() }
                    : {}),
            },
            {
                preserveScroll: true,
                onError: (serverErrors) => {
                    setErrors(serverErrors);
                    setProcessing(false);
                },
                onSuccess: () => {
                    setProcessing(false);
                    onClose();
                },
                onFinish: () => {
                    setProcessing(false);
                },
            },
        );
    };

    return (
        <Dialog
            open={decision !== null}
            onOpenChange={(open) => {
                if (!open && !processing) {
                    onClose();
                }
            }}
        >
            <DialogContent className="max-h-[90vh] overflow-y-auto border-slate-200 bg-white font-['Poppins',sans-serif] sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle className="flex items-center gap-2 text-base font-bold text-[#0F1D3D]">
                        <Icon className={`h-5 w-5 ${meta.iconClass}`} />
                        {meta.title}
                    </DialogTitle>
                    <DialogDescription className="text-xs leading-relaxed text-slate-600">
                        Pengajuan{' '}
                        <span className="font-mono font-semibold text-[#0F1D3D]">
                            {submissionNumber}
                        </span>
                        : {meta.description}
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={handleSubmit} className="space-y-4">
                    {decision === 'approved' && unacceptedDocs.length > 0 && (
                        <div
                            role="alert"
                            className="rounded-lg border border-amber-300 bg-amber-50 p-3 text-xs text-amber-900"
                        >
                            Masih ada{' '}
                            <span className="font-bold">
                                {unacceptedDocs.length} dokumen
                            </span>{' '}
                            yang belum berstatus Diterima. Pastikan seluruh
                            dokumen lampiran diverifikasi terlebih dahulu
                            sebelum menyetujui pengajuan.
                        </div>
                    )}

                    {decision === 'revision_requested' && (
                        <div className="rounded-lg border border-amber-200 bg-amber-50/70 p-3 text-xs text-amber-950">
                            {revisionDocs.length > 0 ? (
                                <>
                                    <p className="font-semibold">
                                        {revisionDocs.length} dokumen ditandai
                                        Perlu Perbaikan (otomatis terlampir ke
                                        riwayat warga):
                                    </p>
                                    <ul className="mt-1 list-disc pl-4">
                                        {revisionDocs.map((doc) => (
                                            <li key={doc.id}>
                                                <span className="font-medium">
                                                    {doc.document_label}:
                                                </span>{' '}
                                                {doc.revision_note}
                                            </li>
                                        ))}
                                    </ul>
                                </>
                            ) : (
                                <p>
                                    Belum ada dokumen yang ditandai Perlu
                                    Perbaikan. Tuliskan pesan perbaikan yang
                                    jelas untuk warga di bawah ini.
                                </p>
                            )}
                        </div>
                    )}

                    {/* Kotak 1: Pesan untuk Pemohon (Publik Warga) */}
                    <div className="space-y-1.5 rounded-xl border border-[#2750B4]/25 bg-[#EAF0FF]/40 p-3.5">
                        <div className="flex items-center gap-1.5 text-xs font-bold text-[#0F1D3D]">
                            <MessageSquare className="h-3.5 w-3.5 text-[#2750B4]" />
                            <Label
                                htmlFor="decision_public_note"
                                className="text-xs font-bold text-[#0F1D3D]"
                            >
                                {meta.publicLabel}
                                {meta.publicRequired && (
                                    <span className="ml-1 text-red-600">*</span>
                                )}
                            </Label>
                        </div>

                        <Textarea
                            id="decision_public_note"
                            rows={3}
                            required={meta.publicRequired}
                            maxLength={MAX_PUBLIC_NOTE}
                            disabled={processing}
                            value={publicNote}
                            onChange={(e) => setPublicNote(e.target.value)}
                            placeholder={meta.publicPlaceholder}
                            className="bg-white text-xs"
                        />
                        <InputError message={errors.public_note} />
                    </div>

                    {/* Kotak 2: Catatan Internal Admin (Opsional & Terpisah) */}
                    <div className="space-y-2 rounded-xl border border-slate-200 bg-[#F7F8FA] p-3.5">
                        <div className="flex items-start gap-2.5">
                            <Checkbox
                                id="toggle_decision_internal"
                                checked={updateInternal}
                                onCheckedChange={(checked) =>
                                    setUpdateInternal(checked === true)
                                }
                                className="mt-0.5"
                            />
                            <Label
                                htmlFor="toggle_decision_internal"
                                className="cursor-pointer text-xs font-semibold text-[#0F1D3D]"
                            >
                                Perbarui Catatan Internal Admin — Rahasia
                                Petugas (tidak terlihat warga)
                            </Label>
                        </div>

                        {updateInternal && (
                            <div className="space-y-1.5 pt-1">
                                <div className="flex items-center gap-1 text-[11px] text-slate-600">
                                    <Lock className="h-3 w-3" />
                                    <span>
                                        Disimpan terpisah di kolom internal
                                        petugas.
                                    </span>
                                </div>
                                <Textarea
                                    id="decision_internal_notes"
                                    rows={3}
                                    maxLength={MAX_INTERNAL_NOTE}
                                    disabled={processing}
                                    value={internalNotes}
                                    onChange={(e) =>
                                        setInternalNotes(e.target.value)
                                    }
                                    placeholder="Catatan internal petugas..."
                                    className="bg-white text-xs"
                                />
                                <InputError message={errors.internal_notes} />
                            </div>
                        )}
                    </div>

                    <InputError
                        message={
                            errors.status ??
                            errors.decision ??
                            errors.submission
                        }
                    />

                    <DialogFooter className="gap-2 sm:gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            disabled={processing}
                            onClick={onClose}
                            className="text-xs"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            disabled={processing}
                            className={`text-xs font-semibold ${meta.buttonClass}`}
                        >
                            {processing ? (
                                <>
                                    <Loader2 className="h-3.5 w-3.5 animate-spin" />
                                    Memproses...
                                </>
                            ) : (
                                meta.confirmLabel
                            )}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
