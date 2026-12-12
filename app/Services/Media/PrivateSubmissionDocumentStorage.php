<?php

namespace App\Services\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Layanan penyimpanan dokumen persyaratan pengajuan warga pada disk privat `local`.
 * Berkas tidak pernah disimpan ke disk `public` dan tidak menghasilkan URL publik.
 */
class PrivateSubmissionDocumentStorage
{
    public const DISK = 'local';

    public const MAX_FILE_SIZE_KB = 5120;

    public const MAX_FILE_SIZE_BYTES = 5242880;

    public const MAX_DOCUMENTS_PER_SUBMISSION = 10;

    /**
     * @var list<string>
     */
    public const ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];

    /**
     * @var list<string>
     */
    public const ALLOWED_MIME_TYPES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    /**
     * @var array<string, string>
     */
    private const MIME_EXTENSION_MAP = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Aturan validasi unggahan dokumen persyaratan (PDF, JPG, JPEG, PNG, WebP maksimal 5 MB).
     *
     * @return list<string>
     */
    public static function validationRules(bool $required = true): array
    {
        $extensions = implode(',', self::ALLOWED_EXTENSIONS);
        $mimeTypes = implode(',', self::ALLOWED_MIME_TYPES);

        return [
            $required ? 'required' : 'nullable',
            'file',
            "mimes:{$extensions}",
            "mimetypes:{$mimeTypes}",
            'max:'.self::MAX_FILE_SIZE_KB,
        ];
    }

    /**
     * Pesan validasi berbahasa Indonesia untuk unggahan dokumen persyaratan.
     *
     * @return array<string, string>
     */
    public static function validationMessages(string $attribute = 'file'): array
    {
        return [
            "{$attribute}.required" => 'Dokumen persyaratan wajib diunggah.',
            "{$attribute}.file" => 'Berkas dokumen tidak valid.',
            "{$attribute}.mimes" => 'Format dokumen harus PDF, JPG, JPEG, PNG, atau WebP.',
            "{$attribute}.mimetypes" => 'Tipe MIME dokumen hanya mendukung PDF, JPG, JPEG, PNG, atau WebP.',
            "{$attribute}.max" => 'Ukuran dokumen maksimal 5 MB per berkas.',
            "{$attribute}.uploaded" => 'Gagal mengunggah dokumen. Pastikan ukuran berkas tidak melebihi 5 MB.',
        ];
    }

    /**
     * Validasi berkas di sisi layanan dan simpan pada disk privat `local` di bawah `submissions/{submission_id}/`.
     *
     * @return array{
     *     disk: string,
     *     file_path: string,
     *     original_name: string,
     *     mime_type: string,
     *     file_size: int,
     * }
     */
    public function storeForSubmission(UploadedFile $file, int $submissionId): array
    {
        if ($submissionId <= 0) {
            throw new InvalidArgumentException('ID pengajuan tidak valid untuk penyimpanan dokumen.');
        }

        if (! $file->isValid()) {
            throw new InvalidArgumentException('Berkas unggahan tidak valid.');
        }

        $fileSize = $file->getSize();

        if (! is_int($fileSize) || $fileSize <= 0 || $fileSize > self::MAX_FILE_SIZE_BYTES) {
            throw new InvalidArgumentException('Ukuran dokumen melebihi batas maksimal 5 MB atau berkas kosong.');
        }

        $mimeType = strtolower(trim((string) $file->getMimeType()));
        $extension = self::MIME_EXTENSION_MAP[$mimeType] ?? null;

        if ($extension === null) {
            throw new InvalidArgumentException('Tipe dokumen tidak diizinkan. Hanya PDF, JPG, JPEG, PNG, dan WebP yang diperbolehkan.');
        }

        $clientExtension = strtolower(trim($file->getClientOriginalExtension()));

        if ($clientExtension !== '' && ! in_array($clientExtension, self::ALLOWED_EXTENSIONS, true)) {
            throw new InvalidArgumentException('Ekstensi berkas tidak diizinkan untuk dokumen persyaratan.');
        }

        $directory = "submissions/{$submissionId}";
        $filename = Str::uuid()->toString().".{$extension}";

        $storedPath = Storage::disk(self::DISK)->putFileAs($directory, $file, $filename);

        if (! is_string($storedPath) || trim($storedPath) === '') {
            throw new RuntimeException('Gagal menyimpan dokumen persyaratan ke storage privat.');
        }

        $normalizedPath = $this->normalizeRelativePath($storedPath);

        if ($normalizedPath === null) {
            throw new RuntimeException('Path hasil penyimpanan dokumen privat tidak valid.');
        }

        return [
            'disk' => self::DISK,
            'file_path' => $normalizedPath,
            'original_name' => $this->sanitizeOriginalName($file->getClientOriginalName(), $extension),
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
        ];
    }

    /**
     * Dapatkan path absolut sistem berkas untuk dokumen privat yang valid.
     */
    public function path(string $relativePath): string
    {
        $normalized = $this->normalizeRelativePath($relativePath);

        if ($normalized === null) {
            throw new InvalidArgumentException('Path dokumen privat tidak valid.');
        }

        return Storage::disk(self::DISK)->path($normalized);
    }

    /**
     * Periksa apakah file dokumen privat tersedia di disk `local`.
     */
    public function exists(?string $relativePath): bool
    {
        $normalized = $this->normalizeRelativePath($relativePath);

        if ($normalized === null) {
            return false;
        }

        return Storage::disk(self::DISK)->exists($normalized);
    }

    /**
     * Hapus berkas dokumen privat dari disk `local` secara aman.
     */
    public function delete(?string $relativePath): bool
    {
        $normalized = $this->normalizeRelativePath($relativePath);

        if ($normalized === null) {
            return false;
        }

        try {
            $disk = Storage::disk(self::DISK);

            if (! $disk->exists($normalized)) {
                return false;
            }

            return $disk->delete($normalized);
        } catch (Throwable $exception) {
            Log::warning('Failed to delete private submission document.', [
                'path' => $normalized,
                'exception' => $exception::class,
            ]);

            return false;
        }
    }

    private function normalizeRelativePath(?string $path): ?string
    {
        if (! is_string($path)) {
            return null;
        }

        $trimmed = ltrim(trim(str_replace('\\', '/', $path)), '/');

        if (
            $trimmed === ''
            || str_contains($trimmed, '..')
            || ! str_starts_with($trimmed, 'submissions/')
        ) {
            return null;
        }

        return $trimmed;
    }

    private function sanitizeOriginalName(string $originalName, string $fallbackExtension): string
    {
        $base = basename(str_replace('\\', '/', $originalName));
        $cleaned = preg_replace('/[\x00-\x1F\x7F]+/u', '', trim($base));

        if (! is_string($cleaned) || $cleaned === '') {
            return "dokumen.{$fallbackExtension}";
        }

        return mb_substr($cleaned, 0, 255);
    }
}
