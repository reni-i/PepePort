<?php

namespace App\Http\Requests\Admin;

use App\Models\VillageActivity;
use App\Services\Media\PublicImageStorage;
use App\Services\Portal\HtmlContentSanitizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

abstract class BaseActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $title = trim((string) $this->input('title', ''));
        $rawSlug = trim((string) $this->input('slug', ''));
        $normalizedSlug = Str::slug($rawSlug !== '' ? $rawSlug : $title);

        $this->merge([
            'title' => $title,
            'slug' => $normalizedSlug,
            'summary' => trim((string) $this->input('summary', '')),
            'location' => trim((string) $this->input('location', '')),
            'organizer' => trim((string) $this->input('organizer', '')) ?: 'Pemerintah Desa Pepe',
            'date_label' => $this->nullableTrimmedInput('date_label'),
            'start_time' => $this->normalizeTimeInput('start_time'),
            'end_time' => $this->normalizeTimeInput('end_time'),
            'time_label' => $this->nullableTrimmedInput('time_label'),
            'image_attribution' => $this->nullableTrimmedInput('image_attribution'),
            'image_source_url' => $this->nullableTrimmedInput('image_source_url'),
            'source_name' => $this->nullableTrimmedInput('source_name'),
            'source_url' => $this->nullableTrimmedInput('source_url'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function baseRules(?int $ignoreActivityId = null): array
    {
        return [
            'title' => ['required', 'string', 'min:5', 'max:200'],
            'slug' => [
                'required',
                'string',
                'max:180',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('village_activities', 'slug')->ignore($ignoreActivityId),
            ],
            'category' => ['required', 'string', Rule::in(VillageActivity::CATEGORIES)],
            'summary' => ['required', 'string', 'min:10', 'max:1000'],
            'description' => ['required', 'string'],
            'activity_date' => ['required', 'date'],
            'date_label' => ['nullable', 'string', 'max:120'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'time_label' => ['nullable', 'string', 'max:120'],
            'location' => ['required', 'string', 'min:3', 'max:255'],
            'organizer' => ['nullable', 'string', 'max:180'],
            'image' => PublicImageStorage::validationRules(required: false),
            'image_attribution' => ['nullable', 'string', 'max:255'],
            'image_source_url' => ['nullable', 'url:http,https', 'max:500'],
            'source_name' => ['nullable', 'string', 'max:160'],
            'source_url' => ['nullable', 'url:http,https', 'max:500'],
            'publication_status' => ['required', 'string', Rule::in(VillageActivity::PUBLICATION_STATUSES)],
            'is_featured' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $sanitizer = app(HtmlContentSanitizer::class);
                $sanitized = $sanitizer->sanitize((string) $this->input('description', ''));

                if ($sanitizer->plainTextLength($sanitized) < 10) {
                    $validator->errors()->add('description', 'Deskripsi kegiatan minimal harus terdiri dari 10 karakter teks.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul kegiatan wajib diisi.',
            'title.min' => 'Judul kegiatan minimal 5 karakter.',
            'title.max' => 'Judul kegiatan maksimal 200 karakter.',
            'slug.required' => 'Slug URL kegiatan wajib diisi.',
            'slug.regex' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung (-).',
            'slug.unique' => 'Slug URL sudah digunakan oleh kegiatan lain.',
            'category.required' => 'Kategori kegiatan wajib dipilih.',
            'category.in' => 'Kategori kegiatan tidak valid.',
            'summary.required' => 'Ringkasan kegiatan wajib diisi.',
            'summary.min' => 'Ringkasan kegiatan minimal 10 karakter.',
            'summary.max' => 'Ringkasan kegiatan maksimal 1000 karakter.',
            'description.required' => 'Deskripsi kegiatan wajib diisi.',
            'activity_date.required' => 'Tanggal kegiatan wajib diisi.',
            'activity_date.date' => 'Format tanggal kegiatan tidak valid.',
            'start_time.date_format' => 'Format waktu mulai harus HH:MM (contoh 08:00).',
            'end_time.date_format' => 'Format waktu selesai harus HH:MM (contoh 11:30).',
            'location.required' => 'Lokasi kegiatan wajib diisi.',
            'location.min' => 'Lokasi kegiatan minimal 3 karakter.',
            'location.max' => 'Lokasi kegiatan maksimal 255 karakter.',
            'publication_status.required' => 'Status publikasi wajib dipilih.',
            'publication_status.in' => 'Status publikasi hanya mendukung Draft atau Dipublikasikan.',
            'image_source_url.url' => 'URL sumber gambar harus diawali http:// atau https://.',
            'source_url.url' => 'URL referensi kegiatan harus diawali http:// atau https://.',
            ...PublicImageStorage::validationMessages(),
        ];
    }

    private function nullableTrimmedInput(string $key): ?string
    {
        $value = $this->input($key);

        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }

    private function normalizeTimeInput(string $key): ?string
    {
        $trimmed = $this->nullableTrimmedInput($key);

        if ($trimmed === null) {
            return null;
        }

        if (preg_match('/^(\d{2}:\d{2}):\d{2}$/', $trimmed, $matches) === 1) {
            return $matches[1];
        }

        return $trimmed;
    }
}
