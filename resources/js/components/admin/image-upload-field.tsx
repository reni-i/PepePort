import {
    ImagePlus,
    Loader2,
    RefreshCw,
    RotateCcw,
    Trash2,
    Upload,
} from 'lucide-react';
import { useEffect, useId, useRef, useState, type ChangeEvent } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';

export interface ImageUploadFieldProps {
    id?: string;
    name?: string;
    label: string;
    value: File | null;
    onChange: (file: File | null) => void;
    existingImageUrl?: string | null;
    existingImageAlt?: string;
    removeExisting?: boolean;
    onRemoveExistingChange?: (remove: boolean) => void;
    error?: string;
    helperText?: string;
    required?: boolean;
    disabled?: boolean;
    loading?: boolean;
    maxSizeMb?: number;
    accept?: string;
    aspectRatioClass?: string;
}

const DEFAULT_ALLOWED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const DEFAULT_ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];
const DEFAULT_ACCEPT = 'image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp';

function formatFileSize(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} B`;
    }

    const kilobytes = bytes / 1024;

    if (kilobytes < 1024) {
        return `${Math.round(kilobytes)} KB`;
    }

    return `${(kilobytes / 1024).toFixed(2)} MB`;
}

function isSupportedImageFile(file: File): boolean {
    const extension = file.name.split('.').pop()?.toLowerCase() ?? '';
    const mimeType = file.type.toLowerCase();

    if (mimeType === 'image/svg+xml' || extension === 'svg') {
        return false;
    }

    const hasValidMime =
        mimeType !== '' && DEFAULT_ALLOWED_MIME_TYPES.includes(mimeType);
    const hasValidExtension =
        extension !== '' && DEFAULT_ALLOWED_EXTENSIONS.includes(extension);

    return hasValidMime && hasValidExtension;
}

export function ImageUploadField({
    id,
    name = 'image',
    label,
    value,
    onChange,
    existingImageUrl = null,
    existingImageAlt = 'Pratinjau gambar',
    removeExisting = false,
    onRemoveExistingChange,
    error,
    helperText,
    required = false,
    disabled = false,
    loading = false,
    maxSizeMb = 2,
    accept = DEFAULT_ACCEPT,
    aspectRatioClass = 'aspect-[16/9]',
}: ImageUploadFieldProps) {
    const generatedId = useId();
    const inputId = id ?? `image-upload-${generatedId}`;
    const inputRef = useRef<HTMLInputElement | null>(null);

    const [previewUrl, setPreviewUrl] = useState<string | null>(null);
    const [clientError, setClientError] = useState<string | null>(null);

    const isLocked = disabled || loading;

    useEffect(() => {
        if (value === null) {
            setPreviewUrl(null);

            if (inputRef.current !== null) {
                inputRef.current.value = '';
            }

            return;
        }

        const objectUrl = URL.createObjectURL(value);
        setPreviewUrl(objectUrl);

        return () => {
            URL.revokeObjectURL(objectUrl);
        };
    }, [value]);

    const handleTriggerPicker = () => {
        if (isLocked) {
            return;
        }

        inputRef.current?.click();
    };

    const handleFileChange = (event: ChangeEvent<HTMLInputElement>) => {
        const selectedFile = event.target.files?.[0] ?? null;

        if (selectedFile === null) {
            return;
        }

        if (!isSupportedImageFile(selectedFile)) {
            setClientError(
                'Format gambar harus JPG, JPEG, PNG, atau WebP. SVG dan format lain tidak diizinkan.',
            );
            event.target.value = '';

            return;
        }

        const maxBytes = maxSizeMb * 1024 * 1024;

        if (selectedFile.size > maxBytes) {
            setClientError(
                `Ukuran gambar (${formatFileSize(selectedFile.size)}) melebihi batas maksimal ${maxSizeMb} MB.`,
            );
            event.target.value = '';

            return;
        }

        setClientError(null);
        onChange(selectedFile);

        if (removeExisting && onRemoveExistingChange) {
            onRemoveExistingChange(false);
        }
    };

    const handleClearSelectedFile = () => {
        setClientError(null);
        onChange(null);

        if (inputRef.current !== null) {
            inputRef.current.value = '';
        }
    };

    const handleMarkRemoveExisting = () => {
        setClientError(null);
        onChange(null);

        if (inputRef.current !== null) {
            inputRef.current.value = '';
        }

        onRemoveExistingChange?.(true);
    };

    const handleRestoreExisting = () => {
        setClientError(null);
        onRemoveExistingChange?.(false);
    };

    const hasNewFile = value !== null && previewUrl !== null;
    const hasActiveExistingImage =
        !hasNewFile &&
        typeof existingImageUrl === 'string' &&
        existingImageUrl.trim() !== '' &&
        !removeExisting;
    const isMarkedForRemoval =
        !hasNewFile &&
        typeof existingImageUrl === 'string' &&
        existingImageUrl.trim() !== '' &&
        removeExisting;

    const displayedPreviewUrl = hasNewFile
        ? previewUrl
        : hasActiveExistingImage
          ? existingImageUrl
          : null;

    const displayError = error ?? clientError ?? undefined;

    return (
        <div className="space-y-2.5">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <Label
                    htmlFor={inputId}
                    className="text-xs font-semibold text-[#1B2434]"
                >
                    {label}{' '}
                    {required && <span className="text-rose-600">*</span>}
                </Label>
                <span className="text-[11px] text-slate-500">
                    JPG, JPEG, PNG, WebP • Maks {maxSizeMb} MB
                </span>
            </div>

            <input
                ref={inputRef}
                id={inputId}
                name={name}
                type="file"
                accept={accept}
                disabled={isLocked}
                onChange={handleFileChange}
                className="sr-only"
            />

            {displayedPreviewUrl !== null ? (
                <div className="overflow-hidden rounded-xl border border-slate-200 bg-[#F7F8FA]">
                    <div
                        className={`relative w-full overflow-hidden bg-slate-100 ${aspectRatioClass}`}
                    >
                        <img
                            src={displayedPreviewUrl}
                            alt={
                                hasNewFile && value !== null
                                    ? `Pratinjau ${value.name}`
                                    : existingImageAlt
                            }
                            className="h-full w-full object-cover"
                        />

                        <div className="absolute top-3 left-3 flex flex-wrap items-center gap-2">
                            {hasNewFile ? (
                                <Badge className="border-[#2750B4]/30 bg-[#2750B4] text-white shadow-xs">
                                    Gambar Baru (Belum Disimpan)
                                </Badge>
                            ) : (
                                <Badge className="border-slate-200 bg-white/95 text-[#1B2434] shadow-xs">
                                    Gambar Tersimpan
                                </Badge>
                            )}
                        </div>

                        {loading && (
                            <div className="absolute inset-0 flex items-center justify-center bg-[#0F1D3D]/55 text-xs font-medium text-white backdrop-blur-[1px]">
                                <span className="inline-flex items-center gap-2 rounded-lg bg-[#0F1D3D]/85 px-3 py-2">
                                    <Loader2 className="h-4 w-4 animate-spin" />
                                    Memproses gambar...
                                </span>
                            </div>
                        )}
                    </div>

                    <div className="flex flex-col gap-3 border-t border-slate-200 bg-white px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                        <div className="min-w-0">
                            {hasNewFile && value !== null ? (
                                <>
                                    <p className="truncate text-xs font-medium text-[#1B2434]">
                                        {value.name}
                                    </p>
                                    <p className="text-[11px] text-slate-500">
                                        {formatFileSize(value.size)} • Siap
                                        diunggah saat disimpan
                                    </p>
                                </>
                            ) : (
                                <>
                                    <p className="text-xs font-medium text-[#1B2434]">
                                        Gambar aktif saat ini
                                    </p>
                                    <p className="text-[11px] text-slate-500">
                                        Pilih gambar baru jika ingin mengganti.
                                    </p>
                                </>
                            )}
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                disabled={isLocked}
                                onClick={handleTriggerPicker}
                                className="h-8 border-slate-200 text-xs font-medium text-[#2750B4] hover:border-[#2750B4]/40 hover:bg-[#EAF0FF]/60 hover:text-[#2750B4]"
                            >
                                <RefreshCw className="h-3.5 w-3.5" />
                                Ganti Gambar
                            </Button>

                            {hasNewFile ? (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    disabled={isLocked}
                                    onClick={handleClearSelectedFile}
                                    className="h-8 border-rose-200 text-xs font-medium text-rose-700 hover:bg-rose-50 hover:text-rose-800"
                                >
                                    <Trash2 className="h-3.5 w-3.5" />
                                    Batalkan Pilihan
                                </Button>
                            ) : (
                                onRemoveExistingChange && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        disabled={isLocked}
                                        onClick={handleMarkRemoveExisting}
                                        className="h-8 border-rose-200 text-xs font-medium text-rose-700 hover:bg-rose-50 hover:text-rose-800"
                                    >
                                        <Trash2 className="h-3.5 w-3.5" />
                                        Hapus Gambar
                                    </Button>
                                )
                            )}
                        </div>
                    </div>
                </div>
            ) : (
                <div className="rounded-xl border border-dashed border-slate-300 bg-[#F7F8FA] p-5 transition-colors hover:border-[#2750B4]/50">
                    <div className="flex flex-col items-center justify-center gap-3 text-center">
                        <div className="flex h-11 w-11 items-center justify-center rounded-full bg-[#EAF0FF] text-[#2750B4]">
                            {loading ? (
                                <Loader2 className="h-5 w-5 animate-spin" />
                            ) : (
                                <ImagePlus className="h-5 w-5" />
                            )}
                        </div>

                        {isMarkedForRemoval ? (
                            <div className="space-y-1">
                                <p className="text-xs font-semibold text-amber-800">
                                    Gambar saat ini ditandai untuk dihapus
                                </p>
                                <p className="text-[11px] text-slate-600">
                                    Gambar akan dihapus permanen setelah
                                    perubahan formulir disimpan.
                                </p>
                            </div>
                        ) : (
                            <div className="space-y-1">
                                <p className="text-xs font-semibold text-[#1B2434]">
                                    Belum ada gambar dipilih
                                </p>
                                <p className="text-[11px] text-slate-500">
                                    Gunakan gambar berformat JPG, JPEG, PNG,
                                    atau WebP dengan ukuran maksimal {maxSizeMb}{' '}
                                    MB.
                                </p>
                            </div>
                        )}

                        <div className="flex flex-wrap items-center justify-center gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                disabled={isLocked}
                                onClick={handleTriggerPicker}
                                className="h-8 border-slate-200 bg-white text-xs font-medium text-[#2750B4] hover:border-[#2750B4]/40 hover:bg-[#EAF0FF]/60 hover:text-[#2750B4]"
                            >
                                <Upload className="h-3.5 w-3.5" />
                                {isMarkedForRemoval
                                    ? 'Pilih Gambar Pengganti'
                                    : 'Pilih Gambar'}
                            </Button>

                            {isMarkedForRemoval && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    disabled={isLocked}
                                    onClick={handleRestoreExisting}
                                    className="h-8 text-xs font-medium text-slate-700 hover:bg-slate-200/70"
                                >
                                    <RotateCcw className="h-3.5 w-3.5" />
                                    Pertahankan Gambar Lama
                                </Button>
                            )}
                        </div>
                    </div>
                </div>
            )}

            {helperText && (
                <p className="text-[11px] leading-relaxed text-slate-500">
                    {helperText}
                </p>
            )}

            <InputError message={displayError} />
        </div>
    );
}
