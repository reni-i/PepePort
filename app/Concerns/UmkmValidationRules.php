<?php

namespace App\Concerns;

use App\Enums\UmkmVerificationStatus;
use App\Models\Umkm;
use App\Services\Media\PublicImageStorage;
use App\Services\Portal\HtmlContentSanitizer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

trait UmkmValidationRules
{
    /**
     * Normalisasi input UMKM dari form admin tanpa mencampur kontak internal dan kontak publik.
     */
    protected function prepareUmkmInputs(): void
    {
        $updates = [];
        $nullableFields = [
            'short_description',
            'description',
            'address',
            'google_maps_url',
            'image_attribution',
            'image_source_url',
            'source_contact',
            'public_contact',
            'social_url',
            'source_url',
            'confirmation_note',
            'source_checked_at',
        ];

        foreach (['name', 'slug', 'category', 'discovery_source', 'verification_status', ...$nullableFields] as $field) {
            $value = $this->input($field);

            if (! is_string($value)) {
                continue;
            }

            $trimmed = trim($value);

            if (
                in_array($field, ['short_description', 'description'], true)
                && $trimmed !== ''
                && (str_contains($trimmed, '<') || str_contains($trimmed, '>'))
            ) {
                $sanitized = app(HtmlContentSanitizer::class)->sanitize($trimmed);
                $trimmed = trim(html_entity_decode(strip_tags($sanitized), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            }

            if (in_array($field, $nullableFields, true) && $trimmed === '') {
                $updates[$field] = null;
            } elseif ($field === 'slug') {
                $updates[$field] = strtolower($trimmed);
            } else {
                $updates[$field] = $trimmed;
            }
        }

        $rawSlug = array_key_exists('slug', $updates) ? $updates['slug'] : $this->input('slug');
        $rawName = array_key_exists('name', $updates) ? $updates['name'] : $this->input('name');

        if ((! is_string($rawSlug) || trim($rawSlug) === '') && is_string($rawName) && trim($rawName) !== '') {
            $updates['slug'] = mb_substr(Str::slug(trim($rawName)), 0, 180);
        }

        if ($this->has('is_contact_public')) {
            $updates['is_contact_public'] = $this->boolean('is_contact_public');
        }

        if ($this->has('village_area_verified')) {
            $updates['village_area_verified'] = $this->boolean('village_area_verified');
        }

        if ($this->has('is_active')) {
            $updates['is_active'] = $this->boolean('is_active');
        }

        if ($this->has('is_image_illustration')) {
            $updates['is_image_illustration'] = $this->boolean('is_image_illustration');
        }

        if ($this->has('is_featured')) {
            $updates['is_featured'] = $this->boolean('is_featured');
        }

        if ($this->input('sort_order') === '') {
            $updates['sort_order'] = 0;
        }

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    /**
     * Aturan validasi bersama untuk pembuatan dan pembaruan data UMKM admin.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function umkmRules(?int $umkmId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'slug' => [
                'required',
                'string',
                'max:180',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                $umkmId === null
                    ? Rule::unique(Umkm::class)
                    : Rule::unique(Umkm::class)->ignore($umkmId),
            ],
            'category' => ['required', 'string', Rule::in(Umkm::CATEGORIES)],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:5000'],
            'address' => ['nullable', 'string', 'max:255'],
            'google_maps_url' => ['nullable', 'string', 'url:http,https', 'max:500'],
            'image' => PublicImageStorage::validationRules(required: false),
            'image_attribution' => ['nullable', 'string', 'max:255'],
            'image_source_url' => ['nullable', 'string', 'url:http,https', 'max:500'],
            'is_image_illustration' => ['sometimes', 'boolean'],
            'source_contact' => ['nullable', 'string', 'max:100'],
            'public_contact' => ['nullable', 'string', 'max:100', 'required_if:is_contact_public,true'],
            'social_url' => ['nullable', 'string', 'url:http,https', 'max:500'],
            'is_contact_public' => ['sometimes', 'boolean'],
            'discovery_source' => ['required', 'string', Rule::in(Umkm::DISCOVERY_SOURCES)],
            'source_url' => ['nullable', 'string', 'url:http,https', 'max:500'],
            'source_checked_at' => ['nullable', 'date'],
            'confirmation_note' => ['nullable', 'string', 'max:2000'],
            'village_area_verified' => ['sometimes', 'boolean'],
            'verification_status' => ['sometimes', 'string', Rule::enum(UmkmVerificationStatus::class)],
            'is_active' => ['sometimes', 'boolean'],
            'is_featured' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    /**
     * Terapkan validasi syarat verifikasi resmi UMKM pada status `verified`.
     */
    protected function validateVerificationEligibility(
        Validator $validator,
        bool $villageAreaVerified,
        ?string $address,
        ?string $shortDescription,
        ?string $description,
        ?string $discoverySource,
        ?string $sourceUrl,
        ?string $confirmationNote,
    ): void {
        if (! $villageAreaVerified) {
            $validator->errors()->add(
                'village_area_verified',
                'UMKM tidak dapat diverifikasi sebelum lokasi dipastikan berada di wilayah Desa Pepe.',
            );
            $validator->errors()->add(
                'verification_status',
                'Status tidak dapat diubah menjadi Terverifikasi sebelum lokasi Desa Pepe dikonfirmasi.',
            );
        }

        if (! is_string($address) || trim($address) === '') {
            $validator->errors()->add(
                'address',
                'Alamat atau lokasi UMKM wajib dicatat sebelum UMKM diverifikasi.',
            );
        }

        $hasSummary = (is_string($shortDescription) && trim($shortDescription) !== '')
            || (is_string($description) && trim($description) !== '');

        if (! $hasSummary) {
            $validator->errors()->add(
                'short_description',
                'Ringkasan atau deskripsi usaha wajib dilengkapi sebelum UMKM diverifikasi.',
            );
        }

        $hasDiscoverySource = is_string($discoverySource) && trim($discoverySource) !== '';
        $hasProof = (is_string($sourceUrl) && trim($sourceUrl) !== '')
            || (is_string($confirmationNote) && trim($confirmationNote) !== '');

        if (! $hasDiscoverySource || ! $hasProof) {
            $validator->errors()->add(
                'confirmation_note',
                'Catatan konfirmasi atau tautan sumber bukti verifikasi wajib diisi sebelum UMKM diverifikasi.',
            );
        }
    }

    /**
     * Pesan validasi berbahasa Indonesia untuk form UMKM admin.
     *
     * @return array<string, string>
     */
    protected function umkmMessages(): array
    {
        return [
            'name.required' => 'Nama usaha UMKM wajib diisi.',
            'name.max' => 'Nama usaha UMKM maksimal 160 karakter.',
            'slug.required' => 'Slug URL UMKM wajib diisi.',
            'slug.max' => 'Slug URL UMKM maksimal 180 karakter.',
            'slug.regex' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung (-).',
            'slug.unique' => 'Slug URL tersebut sudah digunakan UMKM lain.',
            'category.required' => 'Kategori usaha wajib dipilih.',
            'category.in' => 'Kategori usaha yang dipilih tidak valid.',
            'short_description.max' => 'Deskripsi singkat maksimal 500 karakter.',
            'description.max' => 'Deskripsi lengkap maksimal 5000 karakter.',
            'address.max' => 'Alamat maksimal 255 karakter.',
            'google_maps_url.url' => 'URL Google Maps harus berupa tautan http/https yang valid.',
            'google_maps_url.max' => 'URL Google Maps maksimal 500 karakter.',
            'image_attribution.max' => 'Atribusi gambar maksimal 255 karakter.',
            'image_source_url.url' => 'URL sumber gambar harus berupa tautan http/https yang valid.',
            'image_source_url.max' => 'URL sumber gambar maksimal 500 karakter.',
            'social_url.url' => 'Tautan media sosial/website harus berupa URL http/https yang valid.',
            'social_url.max' => 'Tautan media sosial/website maksimal 500 karakter.',
            'source_contact.max' => 'Kontak sumber/internal maksimal 100 karakter.',
            'public_contact.max' => 'Kontak publik maksimal 100 karakter.',
            'public_contact.required_if' => 'Kontak publik wajib diisi apabila izin publikasi kontak diaktifkan.',
            'discovery_source.required' => 'Asal penemuan data wajib dipilih.',
            'discovery_source.in' => 'Asal penemuan data yang dipilih tidak valid.',
            'source_url.url' => 'URL sumber harus berupa tautan http/https yang valid.',
            'source_url.max' => 'URL sumber maksimal 500 karakter.',
            'source_checked_at.date' => 'Tanggal pemeriksaan sumber tidak valid.',
            'confirmation_note.max' => 'Catatan konfirmasi maksimal 2000 karakter.',
            'verification_status.enum' => 'Status verifikasi UMKM tidak valid.',
            'sort_order.integer' => 'Urutan tampilan harus berupa angka bulat.',
            'sort_order.min' => 'Urutan tampilan minimal 0.',
            'sort_order.max' => 'Urutan tampilan maksimal 9999.',
            ...PublicImageStorage::validationMessages(),
        ];
    }
}
