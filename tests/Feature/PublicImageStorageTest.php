<?php

namespace Tests\Feature;

use App\Services\Media\PublicImageStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Tests\TestCase;

class PublicImageStorageTest extends TestCase
{
    public function test_image_validation_accepts_jpg_jpeg_png_and_webp_up_to_2mb(): void
    {
        $validFiles = [
            UploadedFile::fake()->image('sampul.jpg', 200, 200),
            UploadedFile::fake()->image('sampul.jpeg', 200, 200),
            UploadedFile::fake()->image('sampul.png', 200, 200),
            $this->makeValidWebpUploadedFile('sampul.webp'),
        ];

        foreach ($validFiles as $file) {
            $validator = Validator::make(
                ['image' => $file],
                ['image' => PublicImageStorage::validationRules(required: true)],
                PublicImageStorage::validationMessages(),
            );

            $this->assertFalse(
                $validator->fails(),
                'Expected valid image to pass: '.$file->getClientOriginalName().' Errors: '.json_encode($validator->errors()->all()),
            );
        }

        $nullableValidator = Validator::make(
            ['image' => null, 'remove_image' => true],
            [
                'image' => PublicImageStorage::validationRules(required: false),
                'remove_image' => PublicImageStorage::removeFlagRules(),
            ],
            PublicImageStorage::validationMessages(),
        );

        $this->assertFalse($nullableValidator->fails());
    }

    public function test_image_validation_rejects_svg_disallowed_formats_and_oversized_files(): void
    {
        $svgFile = UploadedFile::fake()->createWithContent(
            'vector.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
        );

        $svgValidator = Validator::make(
            ['image' => $svgFile],
            ['image' => PublicImageStorage::validationRules()],
            PublicImageStorage::validationMessages(),
        );
        $this->assertTrue($svgValidator->fails());
        $this->assertArrayHasKey('image', $svgValidator->errors()->toArray());

        $gifFile = UploadedFile::fake()->image('animasi.gif', 100, 100);
        $gifValidator = Validator::make(
            ['image' => $gifFile],
            ['image' => PublicImageStorage::validationRules()],
            PublicImageStorage::validationMessages(),
        );
        $this->assertTrue($gifValidator->fails());
        $this->assertSame(
            'Format gambar harus JPG, JPEG, PNG, atau WebP.',
            $gifValidator->errors()->first('image'),
        );

        $pdfFile = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');
        $pdfValidator = Validator::make(
            ['image' => $pdfFile],
            ['image' => PublicImageStorage::validationRules()],
            PublicImageStorage::validationMessages(),
        );
        $this->assertTrue($pdfValidator->fails());

        $jpegBinary = $this->renderFakeJpegBinary();
        $oversizedImage = UploadedFile::fake()->createWithContent(
            'terlalu-besar.jpg',
            $jpegBinary.str_repeat("\0", (2049 * 1024) - strlen($jpegBinary)),
        );

        $sizeValidator = Validator::make(
            ['image' => $oversizedImage],
            ['image' => PublicImageStorage::validationRules()],
            PublicImageStorage::validationMessages(),
        );
        $this->assertTrue($sizeValidator->fails());
        $this->assertSame(
            'Ukuran gambar maksimal 2 MB.',
            $sizeValidator->errors()->first('image'),
        );
    }

    public function test_storage_saves_with_hashed_filename_resolves_urls_and_deletes_safely(): void
    {
        Storage::fake(PublicImageStorage::DISK);
        $storage = app(PublicImageStorage::class);

        $file = UploadedFile::fake()->image('Foto Asli Berita Desa!!.jpg', 120, 120);
        $storedPath = $storage->store($file, 'portal/berita');

        $this->assertStringStartsWith('portal/berita/', $storedPath);
        $this->assertStringNotContainsString('Foto Asli', $storedPath);
        $this->assertStringEndsWith('.jpg', $storedPath);
        $this->assertTrue($storage->exists($storedPath));
        Storage::disk(PublicImageStorage::DISK)->assertExists($storedPath);

        $this->assertSame('/storage/'.$storedPath, $storage->url($storedPath));
        $this->assertNull($storage->url(null));
        $this->assertNull($storage->url('   '));
        $this->assertNull($storage->url('../rahasia.jpg'));
        $this->assertNull($storage->url('//evil.example.com/a.jpg'));
        $this->assertSame('https://example.com/foto.jpg', $storage->url('https://example.com/foto.jpg'));
        $this->assertSame('/images/fallback.jpg', $storage->url('/images/fallback.jpg'));

        $this->assertFalse($storage->delete(null));
        $this->assertFalse($storage->delete('../outside.jpg'));
        $this->assertFalse($storage->delete('https://example.com/foto.jpg'));
        $this->assertTrue($storage->delete($storedPath));
        $this->assertFalse($storage->exists($storedPath));
    }

    public function test_persist_with_image_replaces_old_file_and_cleans_up_new_file_on_failure(): void
    {
        Storage::fake(PublicImageStorage::DISK);
        $storage = app(PublicImageStorage::class);

        // 1. Simpan baru berhasil -> file baru ada di disk
        $firstFile = UploadedFile::fake()->image('awal.png', 100, 100);
        $firstPath = $storage->persistWithImage(
            newFile: $firstFile,
            removeExisting: false,
            currentPath: null,
            directory: 'portal/umkm',
            persistCallback: static fn (?string $path): ?string => $path,
        );

        $this->assertNotNull($firstPath);
        Storage::disk(PublicImageStorage::DISK)->assertExists($firstPath);

        // 2. Penggantian gagal -> file baru dibersihkan, file lama tetap utuh
        $failedReplacement = UploadedFile::fake()->image('gagal.png', 100, 100);

        try {
            $storage->persistWithImage(
                newFile: $failedReplacement,
                removeExisting: false,
                currentPath: $firstPath,
                directory: 'portal/umkm',
                persistCallback: static function (?string $path): never {
                    throw new RuntimeException('Simulasi gagal simpan database.');
                },
            );
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException) {
            // Expected
        }

        Storage::disk(PublicImageStorage::DISK)->assertExists($firstPath);
        $this->assertCount(1, Storage::disk(PublicImageStorage::DISK)->allFiles('portal/umkm'));

        // 3. Penggantian berhasil -> file baru tersimpan dan file lama dihapus
        $replacementFile = UploadedFile::fake()->image('pengganti.jpg', 100, 100);
        $secondPath = $storage->persistWithImage(
            newFile: $replacementFile,
            removeExisting: false,
            currentPath: $firstPath,
            directory: 'portal/umkm',
            persistCallback: static fn (?string $path): ?string => $path,
        );

        $this->assertNotNull($secondPath);
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk(PublicImageStorage::DISK)->assertMissing($firstPath);
        Storage::disk(PublicImageStorage::DISK)->assertExists($secondPath);

        // 4. Penghapusan gambar eksplisit saat edit -> mengembalikan null dan menghapus file lama
        $afterRemoval = $storage->persistWithImage(
            newFile: null,
            removeExisting: true,
            currentPath: $secondPath,
            directory: 'portal/umkm',
            persistCallback: static fn (?string $path): ?string => $path,
        );

        $this->assertNull($afterRemoval);
        Storage::disk(PublicImageStorage::DISK)->assertMissing($secondPath);
    }

    private function makeValidWebpUploadedFile(string $filename): UploadedFile
    {
        if (function_exists('imagewebp')) {
            return UploadedFile::fake()->image($filename, 50, 50);
        }

        // Minimal valid lossless WebP (1x1 transparent pixel) jika GD tidak kompilasi webp
        $webpBytes = base64_decode('UklGRiQAAABXRUJQVlA4IBgAAAAwAQCdASoBAAEAAwA0JaQAA3AA/vuUAAA=', true);

        return UploadedFile::fake()->createWithContent($filename, is_string($webpBytes) ? $webpBytes : '');
    }

    private function renderFakeJpegBinary(): string
    {
        $fake = UploadedFile::fake()->image('template.jpg', 10, 10);
        $contents = file_get_contents($fake->getRealPath());

        return is_string($contents) ? $contents : '';
    }
}
