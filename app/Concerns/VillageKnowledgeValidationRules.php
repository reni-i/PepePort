<?php

namespace App\Concerns;

use App\Models\VillageKnowledge;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

trait VillageKnowledgeValidationRules
{
    /**
     * Normalisasi input pengetahuan desa sebelum divalidasi.
     */
    protected function prepareVillageKnowledgeInputs(): void
    {
        $updates = [];

        foreach (['title', 'slug', 'category', 'reference_url', 'summary', 'content'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $trimmed = trim($value);

                if (in_array($field, ['reference_url', 'content'], true) && $trimmed === '') {
                    $updates[$field] = null;
                } else {
                    $updates[$field] = $trimmed;
                }
            }
        }

        if ($this->has('keywords')) {
            $normalizedKeywords = $this->normalizeKeywordsInput($this->input('keywords'));

            if ($normalizedKeywords !== null) {
                $updates['keywords'] = $normalizedKeywords;
            }
        }

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    /**
     * Aturan validasi bersama untuk pembuatan dan pembaruan basis pengetahuan.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function villageKnowledgeRules(?int $knowledgeId = null): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'slug' => [
                'required',
                'string',
                'max:160',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                $knowledgeId === null
                    ? Rule::unique(VillageKnowledge::class)
                    : Rule::unique(VillageKnowledge::class)->ignore($knowledgeId),
            ],
            'category' => ['required', 'string', 'max:100'],
            'reference_url' => [
                'nullable',
                'string',
                'max:255',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || $value === '') {
                        return;
                    }

                    if (str_starts_with($value, '/')) {
                        if (str_starts_with($value, '//') || str_starts_with($value, '/\\') || preg_match('/\s/', $value) === 1) {
                            $fail('URL rujukan internal harus diawali satu garis miring (/) yang valid.');
                        }

                        return;
                    }

                    $scheme = parse_url($value, PHP_URL_SCHEME);
                    $isValidUrl = filter_var($value, FILTER_VALIDATE_URL) !== false
                        && is_string($scheme)
                        && in_array(strtolower($scheme), ['http', 'https'], true);

                    if (! $isValidUrl) {
                        $fail('URL rujukan harus berupa path internal (diawali satu /) atau URL HTTP/HTTPS yang valid.');
                    }
                },
            ],
            'keywords' => ['nullable', 'array', 'max:30'],
            'keywords.*' => ['required', 'string', 'max:80'],
            'summary' => ['required', 'string'],
            'content' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Pesan validasi kustom berbahasa Indonesia.
     *
     * @return array<string, string>
     */
    protected function villageKnowledgeMessages(): array
    {
        return [
            'title.required' => 'Judul pengetahuan wajib diisi.',
            'title.string' => 'Judul pengetahuan harus berupa teks.',
            'title.max' => 'Judul pengetahuan maksimal 200 karakter.',
            'slug.required' => 'Slug wajib diisi.',
            'slug.string' => 'Slug harus berupa teks.',
            'slug.max' => 'Slug maksimal 160 karakter.',
            'slug.regex' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung (-).',
            'slug.unique' => 'Slug sudah digunakan (termasuk oleh entri yang berada di arsip terhapus).',
            'category.required' => 'Kategori wajib diisi.',
            'category.string' => 'Kategori harus berupa teks.',
            'category.max' => 'Kategori maksimal 100 karakter.',
            'reference_url.string' => 'URL rujukan harus berupa teks.',
            'reference_url.max' => 'URL rujukan maksimal 255 karakter.',
            'keywords.array' => 'Format kata kunci tidak valid.',
            'keywords.max' => 'Jumlah kata kunci maksimal 30 item.',
            'keywords.*.required' => 'Setiap kata kunci wajib diisi dan tidak boleh kosong.',
            'keywords.*.string' => 'Setiap kata kunci harus berupa teks.',
            'keywords.*.max' => 'Setiap kata kunci maksimal 80 karakter.',
            'summary.required' => 'Ringkasan pengetahuan wajib diisi.',
            'summary.string' => 'Ringkasan pengetahuan harus berupa teks.',
            'content.string' => 'Konten detail harus berupa teks.',
            'is_active.boolean' => 'Status aktif harus berupa nilai benar atau salah.',
        ];
    }

    /**
     * Normalisasi keywords dari string (koma/baris baru) atau array menjadi list unik tanpa nilai kosong.
     * Mengembalikan null jika tipe input bukan string/array agar tetap gagal pada validasi tipe.
     *
     * @return list<mixed>|null
     */
    private function normalizeKeywordsInput(mixed $rawKeywords): ?array
    {
        if ($rawKeywords === null) {
            return [];
        }

        if (is_string($rawKeywords)) {
            $rawItems = preg_split('/[\r\n,]+/u', $rawKeywords);

            if ($rawItems === false) {
                return [];
            }
        } elseif (is_array($rawKeywords)) {
            $rawItems = $rawKeywords;
        } else {
            return null;
        }

        $normalized = [];
        $seen = [];

        foreach ($rawItems as $item) {
            if ($item === null) {
                continue;
            }

            if (! is_string($item)) {
                $normalized[] = $item;

                continue;
            }

            $trimmed = trim($item);

            if ($trimmed === '') {
                continue;
            }

            $dedupeKey = mb_strtolower($trimmed, 'UTF-8');

            if (isset($seen[$dedupeKey])) {
                continue;
            }

            $seen[$dedupeKey] = true;
            $normalized[] = $trimmed;
        }

        return $normalized;
    }
}
