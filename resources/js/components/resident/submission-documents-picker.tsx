import { FileText, Plus, Trash2, Upload } from 'lucide-react';
import { useId, useRef, useState, type ChangeEvent } from 'react';
import InputError from '@/components/input-error';
import { formatSubmissionFileSize } from '@/components/resident/submission-status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { SubmissionUploadLimits } from '@/types';

export interface StagedSubmissionDocument {
    localId: string;
    document_label: string;
    requirement_key: string | null;
    file: File;
}

const ALLOWED_MIME_TYPES = [
    'application/pdf',
    'image/jpeg',
    'image/png',
    'image/webp',
];

const ACCEPT_ATTRIBUTE =
    '.pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp';

function deriveLabelFromFilename(filename: string): string {
    const withoutExt = filename.replace(/\.[^/.]+$/, '').replace(/[_-]+/g, ' ');
    const trimmed = withoutExt.trim();

    return trimmed !== '' ? trimmed.slice(0, 200) : 'Dokumen Persyaratan';
}

export function validateResidentDocumentFile(
    file: File,
    limits: SubmissionUploadLimits,
): string | null {
    const extension = file.name.split('.').pop()?.toLowerCase() ?? '';
    const mimeType = file.type.toLowerCase();
    const allowedExtensions = limits.allowed_extensions.map((ext) =>
        ext.toLowerCase(),
    );

    if (!allowedExtensions.includes(extension)) {
        return `Format "${file.name}" tidak didukung. Gunakan file PDF, JPG, JPEG, PNG, atau WebP.`;
    }

    if (mimeType !== '' && !ALLOWED_MIME_TYPES.includes(mimeType)) {
        return `Tipe file "${file.name}" tidak valid. Gunakan PDF, JPG, JPEG, PNG, atau WebP.`;
    }

    const maxBytes = limits.max_file_size_kb * 1024;

    if (file.size > maxBytes) {
        const maxMb = Math.round(limits.max_file_size_kb / 1024);

        return `Ukuran "${file.name}" (${formatSubmissionFileSize(file.size)}) melebihi batas maksimal ${maxMb} MB per berkas.`;
    }

    return null;
}

interface SubmissionDocumentsPickerProps {
    documents: StagedSubmissionDocument[];
    onChange: (next: StagedSubmissionDocument[]) => void;
    uploadLimits: SubmissionUploadLimits;
    maxAllowedTotal?: number;
    existingCount?: number;
    requirements?: string[];
    errors?: Record<string, string>;
    disabled?: boolean;
    heading?: string;
    description?: string;
}

export function SubmissionDocumentsPicker({
    documents,
    onChange,
    uploadLimits,
    maxAllowedTotal,
    existingCount = 0,
    requirements = [],
    errors = {},
    disabled = false,
    heading = 'Unggah Dokumen Persyaratan (Opsional)',
    description,
}: SubmissionDocumentsPickerProps) {
    const inputId = useId();
    const fileInputRef = useRef<HTMLInputElement | null>(null);
    const [clientErrors, setClientErrors] = useState<string[]>([]);

    const maxTotal = maxAllowedTotal ?? uploadLimits.max_documents;
    const remainingSlots = Math.max(
        0,
        maxTotal - existingCount - documents.length,
    );
    const maxSizeMb = Math.round(uploadLimits.max_file_size_kb / 1024);

    const handleFileSelection = (event: ChangeEvent<HTMLInputElement>) => {
        const selectedFiles = Array.from(event.target.files ?? []);
        event.target.value = '';

        if (selectedFiles.length === 0) {
            return;
        }

        const nextErrors: string[] = [];
        const accepted: StagedSubmissionDocument[] = [];

        for (const file of selectedFiles) {
            if (accepted.length >= remainingSlots) {
                nextErrors.push(
                    `Maksimal ${maxTotal} dokumen per pengajuan. Sisa kuota unggahan: ${remainingSlots} berkas.`,
                );
                break;
            }

            const fileError = validateResidentDocumentFile(file, uploadLimits);

            if (fileError !== null) {
                nextErrors.push(fileError);
                continue;
            }

            accepted.push({
                localId: `${Date.now()}-${Math.random().toString(36).slice(2, 8)}`,
                document_label: deriveLabelFromFilename(file.name),
                requirement_key: null,
                file,
            });
        }

        setClientErrors(nextErrors);

        if (accepted.length > 0) {
            onChange([...documents, ...accepted]);
        }
    };

    const handleUpdateDocument = (
        localId: string,
        patch: Partial<
            Pick<StagedSubmissionDocument, 'document_label' | 'requirement_key'>
        >,
    ) => {
        onChange(
            documents.map((item) =>
                item.localId === localId ? { ...item, ...patch } : item,
            ),
        );
    };

    const handleRemoveDocument = (localId: string) => {
        setClientErrors([]);
        onChange(documents.filter((item) => item.localId !== localId));
    };

    return (
        <div className="space-y-4">
            <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <Label
                        htmlFor={inputId}
                        className="text-sm font-semibold text-[#1B2434]"
                    >
                        {heading}
                    </Label>
                    <p className="mt-0.5 text-xs leading-relaxed text-slate-600">
                        {description ??
                            `Format: ${uploadLimits.allowed_extensions
                                .map((ext) => ext.toUpperCase())
                                .join(
                                    ', ',
                                )} • Maksimal ${maxSizeMb} MB per berkas • Kuota tersisa ${remainingSlots} dari ${maxTotal} dokumen.`}
                    </p>
                </div>

                <div>
                    <input
                        ref={fileInputRef}
                        id={inputId}
                        type="file"
                        multiple
                        accept={ACCEPT_ATTRIBUTE}
                        disabled={disabled || remainingSlots === 0}
                        onChange={handleFileSelection}
                        className="sr-only"
                    />
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        disabled={disabled || remainingSlots === 0}
                        onClick={() => fileInputRef.current?.click()}
                        className="w-full border-[#2750B4]/35 bg-white text-xs font-semibold text-[#2750B4] hover:bg-[#EAF0FF] hover:text-[#1E3F91] sm:w-auto"
                    >
                        <Plus className="h-3.5 w-3.5" />
                        Pilih Berkas
                    </Button>
                </div>
            </div>

            {documents.length === 0 && (
                <button
                    type="button"
                    disabled={disabled || remainingSlots === 0}
                    onClick={() => fileInputRef.current?.click()}
                    className="flex w-full flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 bg-[#F7F8FA] px-4 py-6 text-center transition-colors hover:border-[#2750B4]/50 hover:bg-[#EAF0FF]/35 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <div className="flex h-10 w-10 items-center justify-center rounded-full bg-[#EAF0FF] text-[#2750B4]">
                        <Upload className="h-5 w-5" />
                    </div>
                    <p className="mt-2.5 text-xs font-semibold text-[#1B2434]">
                        Ketuk untuk memilih berkas persyaratan dari perangkat
                        Anda
                    </p>
                    <p className="mt-1 text-[11px] text-slate-500">
                        Tidak semua syarat wajib diunggah sebagai file; unggah
                        berkas pendukung yang relevan saja.
                    </p>
                </button>
            )}

            <InputError message={errors.documents} />

            {clientErrors.length > 0 && (
                <div
                    role="alert"
                    className="space-y-1 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-700"
                >
                    {clientErrors.map((err, idx) => (
                        <p key={idx}>{err}</p>
                    ))}
                </div>
            )}

            {documents.length > 0 && (
                <ul className="space-y-3">
                    {documents.map((doc, index) => {
                        const labelError =
                            errors[`documents.${index}.document_label`];
                        const fileError = errors[`documents.${index}.file`];
                        const reqKeyError =
                            errors[`documents.${index}.requirement_key`];

                        return (
                            <li
                                key={doc.localId}
                                className="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs"
                            >
                                <div className="flex items-start justify-between gap-3">
                                    <div className="flex min-w-0 items-start gap-3">
                                        <span className="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#EAF0FF] text-[#2750B4]">
                                            <FileText className="h-4 w-4" />
                                        </span>
                                        <div className="min-w-0">
                                            <p className="truncate text-xs font-semibold text-[#1B2434]">
                                                {doc.file.name}
                                            </p>
                                            <p className="mt-0.5 text-[11px] text-slate-500">
                                                Ukuran:{' '}
                                                {formatSubmissionFileSize(
                                                    doc.file.size,
                                                )}
                                            </p>
                                        </div>
                                    </div>

                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        disabled={disabled}
                                        onClick={() =>
                                            handleRemoveDocument(doc.localId)
                                        }
                                        aria-label={`Hapus ${doc.file.name}`}
                                        className="h-8 w-8 shrink-0 text-slate-500 hover:bg-red-50 hover:text-red-600"
                                    >
                                        <Trash2 className="h-4 w-4" />
                                    </Button>
                                </div>

                                <div className="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div className="space-y-1.5">
                                        <Label
                                            htmlFor={`${inputId}-label-${doc.localId}`}
                                            className="text-xs font-medium text-slate-700"
                                        >
                                            Nama / Keterangan Dokumen{' '}
                                            <span className="text-red-600">
                                                *
                                            </span>
                                        </Label>
                                        <Input
                                            id={`${inputId}-label-${doc.localId}`}
                                            type="text"
                                            maxLength={200}
                                            disabled={disabled}
                                            value={doc.document_label}
                                            onChange={(e) =>
                                                handleUpdateDocument(
                                                    doc.localId,
                                                    {
                                                        document_label:
                                                            e.target.value,
                                                    },
                                                )
                                            }
                                            placeholder="Contoh: Scan KTP Pemohon"
                                            className="h-9 text-xs"
                                        />
                                        <InputError message={labelError} />
                                    </div>

                                    {requirements.length > 0 && (
                                        <div className="space-y-1.5">
                                            <Label
                                                htmlFor={`${inputId}-req-${doc.localId}`}
                                                className="text-xs font-medium text-slate-700"
                                            >
                                                Terkait Syarat (Opsional)
                                            </Label>
                                            <select
                                                id={`${inputId}-req-${doc.localId}`}
                                                disabled={disabled}
                                                value={
                                                    doc.requirement_key ?? ''
                                                }
                                                onChange={(e) => {
                                                    const val = e.target.value;
                                                    handleUpdateDocument(
                                                        doc.localId,
                                                        {
                                                            requirement_key:
                                                                val !== ''
                                                                    ? val
                                                                    : null,
                                                        },
                                                    );
                                                }}
                                                className="h-9 w-full rounded-md border border-slate-200 bg-white px-2.5 text-xs text-[#1B2434] focus:border-[#2750B4] focus:outline-none"
                                            >
                                                <option value="">
                                                    Pilih syarat terkait
                                                    (opsional)
                                                </option>
                                                {requirements.map(
                                                    (req, reqIdx) => {
                                                        const key = `req-${reqIdx + 1}`;
                                                        return (
                                                            <option
                                                                key={key}
                                                                value={key}
                                                            >
                                                                {req.length > 55
                                                                    ? `${req.slice(0, 52)}...`
                                                                    : req}
                                                            </option>
                                                        );
                                                    },
                                                )}
                                            </select>
                                            <InputError message={reqKeyError} />
                                        </div>
                                    )}
                                </div>

                                <InputError
                                    message={fileError}
                                    className="mt-2"
                                />
                            </li>
                        );
                    })}
                </ul>
            )}
        </div>
    );
}
