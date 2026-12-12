<?php

namespace App\Http\Requests\Admin;

use App\Models\News;
use App\Services\Media\PublicImageStorage;
use App\Services\Portal\HtmlContentSanitizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

abstract class BaseNewsRequest extends FormRequest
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
            'excerpt' => trim((string) $this->input('excerpt', '')),
            'author' => trim((string) $this->input('author', '')) ?: 'Admin Desa Pepe',
            'source_name' => $this->nullableTrimmedInput('source_name'),
            'source_url' => $this->nullableTrimmedInput('source_url'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function baseRules(?int $ignoreNewsId = null): array
    {
        return [
            'title' => ['required', 'string', 'min:5', 'max:200'],
            'slug' => [
                'required',
                'string',
                'max:180',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('news', 'slug')->ignore($ignoreNewsId),
            ],
            'category' => ['required', 'string', Rule::in(News::CATEGORIES)],
            'excerpt' => ['required', 'string', 'min:10', 'max:1000'],
            'content' => ['required', 'string'],
            'image' => PublicImageStorage::validationRules(required: false),
            'published_at' => ['required', 'date'],
            'status' => ['required', 'string', Rule::in(News::STATUSES)],
            'author' => ['nullable', 'string', 'max:160'],
            'source_name' => ['nullable', 'string', 'max:160'],
            'source_url' => ['nullable', 'url:http,https', 'max:500'],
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
                $sanitized = $sanitizer->sanitize((string) $this->input('content', ''));

                if ($sanitizer->plainTextLength($sanitized) < 10) {
                    $validator->errors()->add('content', 'Isi berita minimal harus terdiri dari 10 karakter teks.');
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
            'title.required' => 'Judul berita wajib diisi.',
            'title.min' => 'Judul berita minimal 5 karakter.',
            'title.max' => 'Judul berita maksimal 200 karakter.',
            'slug.required' => 'Slug URL berita wajib diisi.',
            'slug.regex' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung (-).',
            'slug.unique' => 'Slug URL sudah digunakan oleh berita lain.',
            'category.required' => 'Kategori berita wajib dipilih.',
            'category.in' => 'Kategori berita tidak valid.',
            'excerpt.required' => 'Ringkasan berita wajib diisi.',
            'excerpt.min' => 'Ringkasan berita minimal 10 karakter.',
            'excerpt.max' => 'Ringkasan berita maksimal 1000 karakter.',
            'content.required' => 'Isi berita wajib diisi.',
            'published_at.required' => 'Tanggal publikasi wajib diisi.',
            'published_at.date' => 'Format tanggal publikasi tidak valid.',
            'status.required' => 'Status publikasi wajib dipilih.',
            'status.in' => 'Status publikasi hanya mendukung Draft atau Dipublikasikan.',
            'source_url.url' => 'URL sumber berita harus diawali http:// atau https://.',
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
}
