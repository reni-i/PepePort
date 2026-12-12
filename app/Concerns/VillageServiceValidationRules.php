<?php

namespace App\Concerns;

use App\Models\VillageService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

trait VillageServiceValidationRules
{
    /**
     * Normalisasi input layanan desa sebelum validasi.
     */
    protected function prepareVillageServiceInputs(): void
    {
        $updates = [];

        foreach (['title', 'slug', 'category', 'service_channel', 'short_description', 'description', 'estimated_duration', 'fee_information', 'additional_info', 'external_url'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $trimmed = trim($value);

                if (in_array($field, ['estimated_duration', 'fee_information', 'additional_info', 'external_url'], true) && $trimmed === '') {
                    $updates[$field] = null;
                } elseif (in_array($field, ['slug', 'service_channel'], true)) {
                    $updates[$field] = strtolower($trimmed);
                } else {
                    $updates[$field] = $trimmed;
                }
            }
        }

        foreach (['requirements', 'procedures', 'special_notes'] as $listField) {
            if ($this->has($listField)) {
                $normalized = $this->normalizeStringList($this->input($listField));

                if ($normalized !== null) {
                    $updates[$listField] = $normalized;
                }
            }
        }

        if ($this->has('requirement_items') && is_array($this->input('requirement_items'))) {
            $updates['requirement_items'] = $this->normalizeRequirementItems($this->input('requirement_items'));
        }

        if ($this->has('sub_services') && is_array($this->input('sub_services'))) {
            $updates['sub_services'] = $this->normalizeSubServices($this->input('sub_services'));
        }

        $channel = $updates['service_channel'] ?? $this->input('service_channel');
        $externalUrl = array_key_exists('external_url', $updates) ? $updates['external_url'] : $this->input('external_url');

        if ($channel === VillageService::CHANNEL_PLAVON && ($externalUrl === null || $externalUrl === '')) {
            $updates['external_url'] = VillageService::PLAVON_URL;
        }

        $currentRequirements = $updates['requirements'] ?? $this->input('requirements');
        $hasEmptyRequirements = ! is_array($currentRequirements) || $currentRequirements === [];

        if ($hasEmptyRequirements) {
            $derived = $this->deriveSummaryRequirements(
                $updates['requirement_items'] ?? $this->input('requirement_items'),
                $updates['sub_services'] ?? $this->input('sub_services'),
            );

            if ($derived !== []) {
                $updates['requirements'] = $derived;
            }
        }

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    /**
     * Aturan validasi bersama untuk pembuatan dan pembaruan layanan desa.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function villageServiceRules(?int $serviceId = null): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'slug' => [
                'required',
                'string',
                'max:160',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                $serviceId === null
                    ? Rule::unique(VillageService::class)
                    : Rule::unique(VillageService::class)->ignore($serviceId),
            ],
            'category' => ['required', 'string', Rule::in(VillageService::CATEGORIES)],
            'service_channel' => ['sometimes', 'required', 'string', Rule::in(VillageService::CHANNELS)],
            'short_description' => ['required', 'string', 'max:1000'],
            'description' => ['required', 'string'],
            'requirements' => ['required', 'array', 'min:1', 'max:50'],
            'requirements.*' => ['required', 'string', 'max:500'],
            'requirement_items' => ['nullable', 'array', 'max:50'],
            'requirement_items.*.label' => ['required', 'string', 'max:500'],
            'requirement_items.*.requirement_type' => ['required', 'string', Rule::in(VillageService::REQUIREMENT_TYPES)],
            'requirement_items.*.condition_note' => ['nullable', 'string', 'max:500'],
            'procedures' => ['required', 'array', 'min:1', 'max:50'],
            'procedures.*' => ['required', 'string', 'max:500'],
            'estimated_duration' => ['nullable', 'string', 'max:150'],
            'fee_information' => ['nullable', 'string', 'max:150'],
            'additional_info' => ['nullable', 'string', 'max:2000'],
            'special_notes' => ['nullable', 'array', 'max:30'],
            'special_notes.*' => ['required', 'string', 'max:600'],
            'external_url' => ['nullable', 'url:http,https', 'max:255'],
            'sub_services' => ['nullable', 'array', 'max:20'],
            'sub_services.*.title' => ['required', 'string', 'max:200'],
            'sub_services.*.slug' => ['required', 'string', 'max:160', 'distinct', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'sub_services.*.summary' => ['nullable', 'string', 'max:1000'],
            'sub_services.*.action_note' => ['nullable', 'string', 'max:1000'],
            'sub_services.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'sub_services.*.is_active' => ['sometimes', 'boolean'],
            'sub_services.*.requirements' => ['required', 'array', 'min:1', 'max:50'],
            'sub_services.*.requirements.*.label' => ['required', 'string', 'max:500'],
            'sub_services.*.requirements.*.requirement_type' => ['required', 'string', Rule::in(VillageService::REQUIREMENT_TYPES)],
            'sub_services.*.requirements.*.condition_note' => ['nullable', 'string', 'max:500'],
            'sub_services.*.procedures' => ['nullable', 'array', 'max:30'],
            'sub_services.*.procedures.*' => ['required', 'string', 'max:500'],
            'sub_services.*.special_notes' => ['nullable', 'array', 'max:20'],
            'sub_services.*.special_notes.*' => ['required', 'string', 'max:600'],
            'is_featured' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Pesan validasi kustom berbahasa Indonesia.
     *
     * @return array<string, string>
     */
    protected function villageServiceMessages(): array
    {
        return [
            'title.required' => 'Judul layanan wajib diisi.',
            'title.string' => 'Judul layanan harus berupa teks.',
            'title.max' => 'Judul layanan maksimal 200 karakter.',
            'slug.required' => 'Slug layanan wajib diisi.',
            'slug.string' => 'Slug layanan harus berupa teks.',
            'slug.max' => 'Slug layanan maksimal 160 karakter.',
            'slug.regex' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung (-).',
            'slug.unique' => 'Slug sudah digunakan (termasuk oleh layanan yang berada di arsip terhapus).',
            'category.required' => 'Kategori layanan wajib dipilih.',
            'category.string' => 'Kategori layanan harus berupa teks.',
            'category.in' => 'Kategori layanan tidak termasuk dalam daftar kategori resmi.',
            'service_channel.required' => 'Kanal pengurusan layanan wajib dipilih.',
            'service_channel.in' => 'Kanal pengurusan layanan tidak valid.',
            'short_description.required' => 'Deskripsi singkat layanan wajib diisi.',
            'short_description.string' => 'Deskripsi singkat layanan harus berupa teks.',
            'short_description.max' => 'Deskripsi singkat layanan maksimal 1000 karakter.',
            'description.required' => 'Deskripsi lengkap layanan wajib diisi.',
            'description.string' => 'Deskripsi lengkap layanan harus berupa teks.',
            'requirements.required' => 'Daftar persyaratan layanan wajib diisi minimal 1 item.',
            'requirements.array' => 'Format daftar persyaratan tidak valid.',
            'requirements.min' => 'Daftar persyaratan minimal berisi 1 item.',
            'requirements.max' => 'Daftar persyaratan maksimal berisi 50 item.',
            'requirements.*.required' => 'Setiap item persyaratan wajib diisi.',
            'requirements.*.string' => 'Setiap item persyaratan harus berupa teks.',
            'requirements.*.max' => 'Setiap item persyaratan maksimal 500 karakter.',
            'requirement_items.*.label.required' => 'Nama persyaratan terstruktur wajib diisi.',
            'requirement_items.*.requirement_type.required' => 'Jenis ketentuan persyaratan wajib dipilih.',
            'requirement_items.*.requirement_type.in' => 'Jenis ketentuan persyaratan harus wajib, opsional, atau bersyarat.',
            'procedures.required' => 'Daftar prosedur layanan wajib diisi minimal 1 langkah.',
            'procedures.array' => 'Format daftar prosedur tidak valid.',
            'procedures.min' => 'Daftar prosedur minimal berisi 1 langkah.',
            'procedures.max' => 'Daftar prosedur maksimal berisi 50 langkah.',
            'procedures.*.required' => 'Setiap langkah prosedur wajib diisi.',
            'procedures.*.string' => 'Setiap langkah prosedur harus berupa teks.',
            'procedures.*.max' => 'Setiap langkah prosedur maksimal 500 karakter.',
            'estimated_duration.string' => 'Estimasi waktu harus berupa teks.',
            'estimated_duration.max' => 'Estimasi waktu maksimal 150 karakter.',
            'fee_information.string' => 'Informasi biaya harus berupa teks.',
            'fee_information.max' => 'Informasi biaya maksimal 150 karakter.',
            'additional_info.string' => 'Informasi tambahan harus berupa teks.',
            'additional_info.max' => 'Informasi tambahan maksimal 2000 karakter.',
            'external_url.url' => 'Tautan eksternal harus berupa URL http/https yang valid.',
            'external_url.max' => 'Tautan eksternal maksimal 255 karakter.',
            'sub_services.*.title.required' => 'Judul sub-layanan wajib diisi.',
            'sub_services.*.slug.required' => 'Slug sub-layanan wajib diisi.',
            'sub_services.*.slug.distinct' => 'Slug sub-layanan tidak boleh duplikat dalam satu layanan.',
            'sub_services.*.slug.regex' => 'Slug sub-layanan hanya boleh berisi huruf kecil, angka, dan tanda hubung (-).',
            'sub_services.*.requirements.required' => 'Setiap sub-layanan wajib memiliki minimal 1 persyaratan.',
            'sub_services.*.requirements.min' => 'Setiap sub-layanan minimal memiliki 1 persyaratan.',
            'sub_services.*.requirements.*.label.required' => 'Nama persyaratan sub-layanan wajib diisi.',
            'sub_services.*.requirements.*.requirement_type.in' => 'Jenis persyaratan sub-layanan tidak valid.',
            'is_featured.boolean' => 'Status unggulan harus berupa nilai benar atau salah.',
            'sort_order.integer' => 'Urutan tampilan harus berupa bilangan bulat.',
            'sort_order.min' => 'Urutan tampilan minimal 0.',
            'sort_order.max' => 'Urutan tampilan maksimal 65535.',
            'is_active.boolean' => 'Status aktif harus berupa nilai benar atau salah.',
        ];
    }

    /**
     * Trim item string dan buang item kosong tanpa menghilangkan item non-string agar validasi tipe tetap berjalan.
     *
     * @return list<mixed>|null
     */
    private function normalizeStringList(mixed $raw): ?array
    {
        if (! is_array($raw)) {
            return null;
        }

        $result = [];

        foreach ($raw as $item) {
            if ($item === null) {
                continue;
            }

            if (! is_string($item)) {
                $result[] = $item;

                continue;
            }

            $trimmed = trim($item);

            if ($trimmed !== '') {
                $result[] = $trimmed;
            }
        }

        return $result;
    }

    /**
     * @param  array<mixed>  $items
     * @return list<array<string, mixed>>
     */
    private function normalizeRequirementItems(array $items): array
    {
        $normalized = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $label = is_string($item['label'] ?? null) ? trim($item['label']) : '';
            $type = is_string($item['requirement_type'] ?? null) ? strtolower(trim($item['requirement_type'])) : VillageService::REQUIREMENT_TYPE_MANDATORY;
            $condition = is_string($item['condition_note'] ?? null) ? trim($item['condition_note']) : null;

            if ($label === '' && ($condition === null || $condition === '')) {
                continue;
            }

            $normalized[] = [
                'label' => $label,
                'requirement_type' => $type === '' ? VillageService::REQUIREMENT_TYPE_MANDATORY : $type,
                'condition_note' => $condition !== '' ? $condition : null,
            ];
        }

        return $normalized;
    }

    /**
     * @param  array<mixed>  $subServices
     * @return list<array<string, mixed>>
     */
    private function normalizeSubServices(array $subServices): array
    {
        $normalized = [];

        foreach ($subServices as $index => $sub) {
            if (! is_array($sub)) {
                continue;
            }

            $title = is_string($sub['title'] ?? null) ? trim($sub['title']) : '';
            $slug = is_string($sub['slug'] ?? null) ? strtolower(trim($sub['slug'])) : '';
            $summary = is_string($sub['summary'] ?? null) ? trim($sub['summary']) : null;
            $actionNote = is_string($sub['action_note'] ?? null) ? trim($sub['action_note']) : null;
            $requirements = is_array($sub['requirements'] ?? null)
                ? $this->normalizeRequirementItems($sub['requirements'])
                : [];
            $procedures = isset($sub['procedures']) ? ($this->normalizeStringList($sub['procedures']) ?? []) : [];
            $specialNotes = isset($sub['special_notes']) ? ($this->normalizeStringList($sub['special_notes']) ?? []) : [];

            if ($title === '' && $slug === '' && $requirements === []) {
                continue;
            }

            $normalized[] = [
                'title' => $title,
                'slug' => $slug,
                'summary' => $summary !== '' ? $summary : null,
                'action_note' => $actionNote !== '' ? $actionNote : null,
                'requirements' => $requirements,
                'procedures' => $procedures !== [] ? $procedures : null,
                'special_notes' => $specialNotes !== [] ? $specialNotes : null,
                'sort_order' => isset($sub['sort_order']) && is_numeric($sub['sort_order']) ? (int) $sub['sort_order'] : ($index + 1),
                'is_active' => array_key_exists('is_active', $sub) ? (bool) $sub['is_active'] : true,
            ];
        }

        return $normalized;
    }

    /**
     * Susun ringkasan string datar untuk kolom requirements apabila admin/seeder mengirim struktur bertingkat.
     *
     * @return list<string>
     */
    private function deriveSummaryRequirements(mixed $requirementItems, mixed $subServices): array
    {
        $summary = [];

        if (is_array($requirementItems)) {
            foreach ($requirementItems as $item) {
                if (! is_array($item) || ! is_string($item['label'] ?? null) || trim($item['label']) === '') {
                    continue;
                }

                $label = trim($item['label']);
                $condition = is_string($item['condition_note'] ?? null) ? trim($item['condition_note']) : '';
                $summary[] = $condition !== '' ? "{$label} ({$condition})" : $label;
            }
        }

        if ($summary === [] && is_array($subServices)) {
            foreach ($subServices as $sub) {
                if (! is_array($sub) || ! is_string($sub['title'] ?? null) || trim($sub['title']) === '') {
                    continue;
                }

                $summary[] = trim($sub['title']);
            }
        }

        return array_slice($summary, 0, 50);
    }
}
