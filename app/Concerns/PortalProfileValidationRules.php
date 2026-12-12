<?php

namespace App\Concerns;

use App\Enums\PotentialActivityStatus;
use App\Enums\PotentialSourceType;
use App\Models\VillageOfficial;
use App\Services\Media\PublicImageStorage;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

trait PortalProfileValidationRules
{
    /**
     * Normalisasi input teks opsional menjadi null jika hanya spasi.
     *
     * @param  list<string>  $nullableFields
     * @param  list<string>  $requiredTrimFields
     */
    protected function trimPortalInputs(array $requiredTrimFields, array $nullableFields): void
    {
        $updates = [];

        foreach ($requiredTrimFields as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $updates[$field] = trim($value);
            }
        }

        foreach ($nullableFields as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $trimmed = trim($value);
                $updates[$field] = $trimmed === '' ? null : $trimmed;
            }
        }

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    /**
     * Validasi URL rujukan internal (/path) atau HTTP/HTTPS eksternal yang aman.
     *
     * @return ValidationRule|Closure(string, mixed, Closure(string): void): void
     */
    protected function safePortalLinkRule(): ValidationRule|Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || $value === '') {
                return;
            }

            if (str_starts_with($value, '/')) {
                if (str_starts_with($value, '//') || str_starts_with($value, '/\\') || preg_match('/\s/', $value) === 1) {
                    $fail('Tautan internal harus diawali satu garis miring (/) yang valid.');
                }

                return;
            }

            $scheme = parse_url($value, PHP_URL_SCHEME);
            $isValidUrl = filter_var($value, FILTER_VALIDATE_URL) !== false
                && is_string($scheme)
                && in_array(strtolower($scheme), ['http', 'https'], true);

            if (! $isValidUrl) {
                $fail('Tautan harus berupa path internal (diawali satu /) atau URL HTTP/HTTPS yang valid.');
            }
        };
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function officialRules(bool $withRemovePhoto = false): array
    {
        $rules = [
            'name' => ['nullable', 'string', 'max:150'],
            'role_title' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', Rule::in(VillageOfficial::CATEGORIES)],
            'scope' => ['nullable', 'string', 'max:1000'],
            'photo' => PublicImageStorage::validationRules(required: false),
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['sometimes', 'boolean'],
        ];

        if ($withRemovePhoto) {
            $rules['remove_photo'] = PublicImageStorage::removeFlagRules();
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    protected function officialMessages(): array
    {
        return [
            'name.string' => 'Nama pejabat harus berupa teks.',
            'name.max' => 'Nama pejabat maksimal 150 karakter.',
            'role_title.required' => 'Nama jabatan wajib diisi.',
            'role_title.string' => 'Nama jabatan harus berupa teks.',
            'role_title.max' => 'Nama jabatan maksimal 150 karakter.',
            'category.required' => 'Kategori unsur pemerintahan wajib dipilih.',
            'category.in' => 'Kategori unsur pemerintahan tidak valid.',
            'scope.string' => 'Uraian tugas harus berupa teks.',
            'scope.max' => 'Uraian tugas maksimal 1000 karakter.',
            'sort_order.integer' => 'Urutan tampilan harus berupa angka bulat.',
            'sort_order.min' => 'Urutan tampilan minimal 0.',
            'sort_order.max' => 'Urutan tampilan maksimal 999.',
            'is_active.boolean' => 'Status aktif harus berupa nilai benar atau salah.',
            ...PublicImageStorage::validationMessages('photo', 'remove_photo'),
        ];
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function potentialRules(bool $withRemoveImage = false): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:160'],
            'tag' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:2000'],
            'image' => PublicImageStorage::validationRules(required: false),
            'link_url' => ['nullable', 'string', 'max:255', $this->safePortalLinkRule()],
            'link_label' => ['nullable', 'string', 'max:100'],
            'data_year' => ['sometimes', 'nullable', 'integer', 'min:1990', 'max:'.((int) date('Y') + 1)],
            'publication_year' => ['sometimes', 'nullable', 'integer', 'min:1990', 'max:'.((int) date('Y') + 1)],
            'source_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'source_type' => ['sometimes', 'nullable', 'string', Rule::enum(PotentialSourceType::class)],
            'source_url' => ['sometimes', 'nullable', 'string', 'url:http,https', 'max:500'],
            'activity_status' => ['sometimes', 'nullable', 'string', Rule::enum(PotentialActivityStatus::class)],
            'confirmation_note' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['sometimes', 'boolean'],
        ];

        if ($withRemoveImage) {
            $rules['remove_image'] = PublicImageStorage::removeFlagRules();
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    protected function potentialMessages(): array
    {
        return [
            'title.required' => 'Judul potensi desa wajib diisi.',
            'title.string' => 'Judul potensi desa harus berupa teks.',
            'title.max' => 'Judul potensi desa maksimal 160 karakter.',
            'tag.required' => 'Label kategori potensi wajib diisi.',
            'tag.string' => 'Label kategori potensi harus berupa teks.',
            'tag.max' => 'Label kategori potensi maksimal 100 karakter.',
            'description.required' => 'Deskripsi potensi desa wajib diisi.',
            'description.string' => 'Deskripsi potensi desa harus berupa teks.',
            'description.max' => 'Deskripsi potensi desa maksimal 2000 karakter.',
            'link_url.string' => 'Tautan potensi harus berupa teks.',
            'link_url.max' => 'Tautan potensi maksimal 255 karakter.',
            'link_label.string' => 'Label tautan harus berupa teks.',
            'link_label.max' => 'Label tautan maksimal 100 karakter.',
            'data_year.integer' => 'Tahun data harus berupa angka tahun yang valid.',
            'data_year.min' => 'Tahun data minimal 1990.',
            'data_year.max' => 'Tahun data melebihi batas tahun yang diizinkan.',
            'publication_year.integer' => 'Tahun publikasi harus berupa angka tahun yang valid.',
            'publication_year.min' => 'Tahun publikasi minimal 1990.',
            'publication_year.max' => 'Tahun publikasi melebihi batas tahun yang diizinkan.',
            'source_name.max' => 'Nama sumber maksimal 255 karakter.',
            'source_type.enum' => 'Jenis sumber potensi tidak valid.',
            'source_url.url' => 'URL sumber harus berupa tautan http/https yang valid.',
            'source_url.max' => 'URL sumber maksimal 500 karakter.',
            'activity_status.enum' => 'Status aktivitas potensi tidak valid.',
            'confirmation_note.max' => 'Catatan konfirmasi maksimal 2000 karakter.',
            'sort_order.integer' => 'Urutan tampilan harus berupa angka bulat.',
            'sort_order.min' => 'Urutan tampilan minimal 0.',
            'sort_order.max' => 'Urutan tampilan maksimal 999.',
            'is_active.boolean' => 'Status aktif harus berupa nilai benar atau salah.',
            ...PublicImageStorage::validationMessages('image', 'remove_image'),
        ];
    }
}
