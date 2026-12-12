<?php

namespace App\Services\Media;

use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Layanan terpusat untuk penyimpanan, resolusi URL, penggantian aman,
 * dan pembersihan gambar publik pada disk Laravel Storage `public`.
 */
class PublicImageStorage
{
    public const DISK = 'public';

    public const MAX_FILE_SIZE_KB = 2048;

    /**
     * @var list<string>
     */
    public const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    /**
     * @var list<string>
     */
    public const ALLOWED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * Aturan validasi unggahan gambar portal (JPG, JPEG, PNG, WebP, maksimal 2 MB).
     *
     * @return list<string>
     */
    public static function validationRules(
        bool $required = false,
        int $maxKilobytes = self::MAX_FILE_SIZE_KB,
    ): array {
        $extensions = implode(',', self::ALLOWED_EXTENSIONS);
        $mimeTypes = implode(',', self::ALLOWED_MIME_TYPES);

        return [
            $required ? 'required' : 'nullable',
            'file',
            'image',
            "mimes:{$extensions}",
            "mimetypes:{$mimeTypes}",
            "max:{$maxKilobytes}",
        ];
    }

    /**
     * Aturan validasi penanda penghapusan gambar tersimpan saat pembaruan data.
     *
     * @return list<string>
     */
    public static function removeFlagRules(): array
    {
        return ['sometimes', 'boolean'];
    }

    /**
     * Pesan validasi kustom berbahasa Indonesia untuk field unggahan gambar portal.
     *
     * @return array<string, string>
     */
    public static function validationMessages(
        string $attribute = 'image',
        string $removeAttribute = 'remove_image',
        int $maxMegabytes = 2,
    ): array {
        return [
            "{$attribute}.required" => 'Gambar wajib diunggah.',
            "{$attribute}.file" => 'Berkas gambar tidak valid.',
            "{$attribute}.image" => 'File harus berupa gambar yang valid (SVG tidak diizinkan).',
            "{$attribute}.mimes" => 'Format gambar harus JPG, JPEG, PNG, atau WebP.',
            "{$attribute}.mimetypes" => 'Tipe MIME gambar hanya mendukung JPG, JPEG, PNG, atau WebP.',
            "{$attribute}.max" => "Ukuran gambar maksimal {$maxMegabytes} MB.",
            "{$attribute}.uploaded" => "Gagal mengunggah gambar. Pastikan ukuran file tidak melebihi {$maxMegabytes} MB.",
            "{$removeAttribute}.boolean" => 'Penanda penghapusan gambar tidak valid.',
        ];
    }

    /**
     * Simpan gambar baru pada disk `public` dengan nama acak/hash.
     */
    public function store(UploadedFile $file, string $directory = 'portal'): string
    {
        $cleanDirectory = $this->sanitizeDirectory($directory);
        $storedPath = $file->store($cleanDirectory, self::DISK);

        if (! is_string($storedPath) || trim($storedPath) === '') {
            throw new RuntimeException('Gagal menyimpan file gambar ke storage publik.');
        }

        return $this->normalizeRelativePath($storedPath)
            ?? throw new RuntimeException('Path hasil penyimpanan gambar tidak valid.');
    }

    /**
     * Simpan perubahan model bersama unggahan/penggantian/penghapusan gambar secara aman:
     * - File baru dibersihkan jika callback penyimpanan gagal.
     * - File lama hanya dihapus setelah perubahan data berhasil diproses.
     *
     * @template TReturn
     *
     * @param  Closure(?string): TReturn  $persistCallback
     * @return TReturn
     */
    public function persistWithImage(
        ?UploadedFile $newFile,
        bool $removeExisting,
        ?string $currentPath,
        string $directory,
        Closure $persistCallback,
    ): mixed {
        $normalizedCurrentPath = $this->normalizeRelativePath($currentPath);
        $uploadedPath = $newFile !== null
            ? $this->store($newFile, $directory)
            : null;

        $targetPath = match (true) {
            $uploadedPath !== null => $uploadedPath,
            $removeExisting => null,
            default => $normalizedCurrentPath ?? $currentPath,
        };

        try {
            $result = DB::transaction(static fn (): mixed => $persistCallback($targetPath));
        } catch (Throwable $exception) {
            if ($uploadedPath !== null) {
                $this->delete($uploadedPath);
            }

            throw $exception;
        }

        if ($normalizedCurrentPath !== null && $normalizedCurrentPath !== $targetPath) {
            $this->delete($normalizedCurrentPath);
        }

        return $result;
    }

    /**
     * Hapus file gambar relatif pada disk `public` dengan aman.
     */
    public function delete(?string $path): bool
    {
        $relativePath = $this->normalizeRelativePath($path);

        if ($relativePath === null) {
            return false;
        }

        try {
            $disk = Storage::disk(self::DISK);

            if (! $disk->exists($relativePath)) {
                return false;
            }

            return $disk->delete($relativePath);
        } catch (Throwable $exception) {
            Log::warning('Failed to delete public image file.', [
                'path' => $relativePath,
                'exception' => $exception::class,
            ]);

            return false;
        }
    }

    /**
     * Periksa apakah file gambar relatif tersedia di disk `public`.
     */
    public function exists(?string $path): bool
    {
        $relativePath = $this->normalizeRelativePath($path);

        if ($relativePath === null) {
            return false;
        }

        return Storage::disk(self::DISK)->exists($relativePath);
    }

    /**
     * Ubah path relatif database menjadi URL publik yang aman untuk frontend.
     * Mengembalikan null jika path kosong, serta mempertahankan URL eksternal/root path yang sudah valid.
     */
    public function url(?string $path): ?string
    {
        if (! is_string($path)) {
            return null;
        }

        $trimmed = trim($path);

        if ($trimmed === '') {
            return null;
        }

        if (str_starts_with($trimmed, 'https://') || str_starts_with($trimmed, 'http://')) {
            return $trimmed;
        }

        if (str_starts_with($trimmed, '/')) {
            return str_starts_with($trimmed, '//') || str_contains($trimmed, '..')
                ? null
                : $trimmed;
        }

        $relativePath = $this->normalizeRelativePath($trimmed);

        if ($relativePath === null) {
            return null;
        }

        $diskUrl = Storage::disk(self::DISK)->url($relativePath);

        if (config('filesystems.disks.'.self::DISK.'.driver') === 'local') {
            $parsedPath = parse_url($diskUrl, PHP_URL_PATH);

            if (is_string($parsedPath) && $parsedPath !== '') {
                return $parsedPath;
            }

            return '/storage/'.$relativePath;
        }

        return $diskUrl;
    }

    private function sanitizeDirectory(string $directory): string
    {
        $normalized = trim(str_replace('\\', '/', $directory), '/');

        if ($normalized === '' || str_contains($normalized, '..')) {
            return 'portal';
        }

        return $normalized;
    }

    private function normalizeRelativePath(?string $path): ?string
    {
        if (! is_string($path)) {
            return null;
        }

        $trimmed = trim(str_replace('\\', '/', $path));

        if (
            $trimmed === ''
            || str_starts_with($trimmed, 'http://')
            || str_starts_with($trimmed, 'https://')
            || str_starts_with($trimmed, '/')
            || str_contains($trimmed, '..')
        ) {
            return null;
        }

        $cleaned = ltrim($trimmed, '/');

        return $cleaned !== '' ? $cleaned : null;
    }
}
