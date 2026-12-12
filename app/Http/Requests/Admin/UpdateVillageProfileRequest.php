<?php

namespace App\Http\Requests\Admin;

use App\Concerns\PortalProfileValidationRules;
use App\Services\Media\PublicImageStorage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateVillageProfileRequest extends FormRequest
{
    use PortalProfileValidationRules;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        $this->trimPortalInputs(
            requiredTrimFields: [
                'portal_name',
                'portal_tagline',
                'hero_subtitle',
                'hero_title',
                'hero_description',
                'village_name',
            ],
            nullableFields: [
                'hero_image_caption',
                'district_name',
                'regency_name',
                'province_name',
                'region_code',
                'postal_code',
                'area_size',
                'population_summary',
                'territory_divisions',
                'profile_hero_subtitle',
                'profile_hero_title',
                'profile_hero_description',
                'history_title',
                'vision_text',
                'office_address',
                'service_hours',
                'official_phone',
                'official_email',
                'official_instagram',
                'map_latitude',
                'map_longitude',
            ],
        );

        $updates = [];

        if ($this->has('history_paragraphs') && is_array($this->input('history_paragraphs'))) {
            $paragraphs = [];

            foreach ($this->input('history_paragraphs') as $item) {
                if ($item === null) {
                    continue;
                }

                if (! is_string($item)) {
                    $paragraphs[] = $item;

                    continue;
                }

                $trimmed = trim($item);

                if ($trimmed !== '') {
                    $paragraphs[] = $trimmed;
                }
            }

            $updates['history_paragraphs'] = $paragraphs;
        }

        if ($this->has('missions') && is_array($this->input('missions'))) {
            $missions = [];

            foreach ($this->input('missions') as $item) {
                if ($item === null) {
                    continue;
                }

                if (! is_array($item)) {
                    $missions[] = $item;

                    continue;
                }

                $code = is_string($item['code'] ?? null) ? trim($item['code']) : ($item['code'] ?? '');
                $title = is_string($item['title'] ?? null) ? trim($item['title']) : ($item['title'] ?? '');
                $description = is_string($item['description'] ?? null) ? trim($item['description']) : ($item['description'] ?? '');

                if ($code === '' && $title === '' && $description === '') {
                    continue;
                }

                $missions[] = [
                    'code' => $code,
                    'title' => $title,
                    'description' => $description,
                ];
            }

            $updates['missions'] = $missions;
        }

        if ($this->has('public_facilities') && is_array($this->input('public_facilities'))) {
            $facilities = [];

            foreach ($this->input('public_facilities') as $item) {
                if ($item === null) {
                    continue;
                }

                if (! is_array($item)) {
                    $facilities[] = $item;

                    continue;
                }

                $name = is_string($item['name'] ?? null) ? trim($item['name']) : ($item['name'] ?? '');
                $status = is_string($item['status'] ?? null) ? trim($item['status']) : ($item['status'] ?? '');

                if ($name === '' && $status === '') {
                    continue;
                }

                $facilities[] = [
                    'name' => $name,
                    'status' => $status,
                ];
            }

            $updates['public_facilities'] = $facilities;
        }

        if ($this->boolean('sync_collections')) {
            $updates['history_paragraphs'] ??= [];
            $updates['missions'] ??= [];
            $updates['public_facilities'] ??= [];
        }

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'portal_name' => ['required', 'string', 'max:80'],
            'portal_tagline' => ['required', 'string', 'max:140'],
            'logo' => PublicImageStorage::validationRules(required: false),
            'remove_logo' => PublicImageStorage::removeFlagRules(),

            'hero_subtitle' => ['required', 'string', 'max:160'],
            'hero_title' => ['required', 'string', 'max:200'],
            'hero_description' => ['required', 'string', 'max:2000'],
            'hero_image' => PublicImageStorage::validationRules(required: false),
            'remove_hero_image' => PublicImageStorage::removeFlagRules(),
            'hero_image_caption' => ['nullable', 'string', 'max:255'],

            'village_name' => ['required', 'string', 'max:120'],
            'district_name' => ['nullable', 'string', 'max:120'],
            'regency_name' => ['nullable', 'string', 'max:120'],
            'province_name' => ['nullable', 'string', 'max:120'],
            'region_code' => ['nullable', 'string', 'max:50'],
            'postal_code' => ['nullable', 'string', 'max:15', 'regex:/^[0-9]{5}$/'],

            'area_size' => ['nullable', 'string', 'max:80'],
            'population_summary' => ['nullable', 'string', 'max:80'],
            'territory_divisions' => ['nullable', 'string', 'max:120'],

            'profile_hero_subtitle' => ['nullable', 'string', 'max:160'],
            'profile_hero_title' => ['nullable', 'string', 'max:200'],
            'profile_hero_description' => ['nullable', 'string', 'max:2000'],

            'history_title' => ['nullable', 'string', 'max:200'],
            'history_paragraphs' => ['nullable', 'array', 'max:15'],
            'history_paragraphs.*' => ['required', 'string', 'max:3000'],
            'history_image' => PublicImageStorage::validationRules(required: false),
            'remove_history_image' => PublicImageStorage::removeFlagRules(),

            'vision_text' => ['nullable', 'string', 'max:2000'],
            'missions' => ['nullable', 'array', 'max:12'],
            'missions.*.code' => ['required', 'string', 'max:20'],
            'missions.*.title' => ['required', 'string', 'max:160'],
            'missions.*.description' => ['required', 'string', 'max:1000'],

            'public_facilities' => ['nullable', 'array', 'max:20'],
            'public_facilities.*.name' => ['required', 'string', 'max:160'],
            'public_facilities.*.status' => ['required', 'string', 'max:255'],

            'office_address' => ['nullable', 'string', 'max:500'],
            'service_hours' => ['nullable', 'string', 'max:200'],
            'official_phone' => ['nullable', 'string', 'max:50', 'regex:/^[0-9+\-\s().]{6,30}$/'],
            'official_email' => ['nullable', 'string', 'email:rfc', 'max:120'],
            'official_instagram' => ['nullable', 'string', 'url:http,https', 'max:255'],
            'map_latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:map_longitude'],
            'map_longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:map_latitude'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'portal_name.required' => 'Nama portal wajib diisi.',
            'portal_name.max' => 'Nama portal maksimal 80 karakter.',
            'portal_tagline.required' => 'Tagline portal wajib diisi.',
            'portal_tagline.max' => 'Tagline portal maksimal 140 karakter.',
            'hero_subtitle.required' => 'Subjudul hero beranda wajib diisi.',
            'hero_subtitle.max' => 'Subjudul hero beranda maksimal 160 karakter.',
            'hero_title.required' => 'Judul hero beranda wajib diisi.',
            'hero_title.max' => 'Judul hero beranda maksimal 200 karakter.',
            'hero_description.required' => 'Deskripsi hero beranda wajib diisi.',
            'hero_description.max' => 'Deskripsi hero beranda maksimal 2000 karakter.',
            'hero_image_caption.max' => 'Keterangan foto hero maksimal 255 karakter.',
            'village_name.required' => 'Nama desa wajib diisi.',
            'village_name.max' => 'Nama desa maksimal 120 karakter.',
            'postal_code.regex' => 'Kode pos harus terdiri dari 5 digit angka.',
            'history_paragraphs.array' => 'Format paragraf sejarah tidak valid.',
            'history_paragraphs.max' => 'Paragraf sejarah maksimal 15 paragraf.',
            'history_paragraphs.*.required' => 'Isi paragraf sejarah tidak boleh kosong.',
            'history_paragraphs.*.string' => 'Setiap paragraf sejarah harus berupa teks.',
            'missions.array' => 'Format daftar misi tidak valid.',
            'missions.max' => 'Daftar misi maksimal 12 item.',
            'missions.*.code.required' => 'Kode misi wajib diisi.',
            'missions.*.title.required' => 'Judul misi wajib diisi.',
            'missions.*.description.required' => 'Deskripsi misi wajib diisi.',
            'public_facilities.array' => 'Format daftar fasilitas publik tidak valid.',
            'public_facilities.max' => 'Daftar fasilitas publik maksimal 20 item.',
            'public_facilities.*.name.required' => 'Nama fasilitas publik wajib diisi.',
            'public_facilities.*.status.required' => 'Keterangan status fasilitas wajib diisi.',
            'official_phone.regex' => 'Nomor telepon resmi hanya boleh berisi angka, spasi, dan simbol telepon yang valid.',
            'official_email.email' => 'Format email resmi desa tidak valid.',
            'official_instagram.url' => 'Tautan Instagram resmi harus berupa URL http/https yang valid.',
            'official_instagram.max' => 'Tautan Instagram resmi maksimal 255 karakter.',
            'map_latitude.numeric' => 'Latitude peta harus berupa angka.',
            'map_latitude.between' => 'Latitude peta harus di antara -90 sampai 90.',
            'map_latitude.required_with' => 'Latitude wajib diisi bersama longitude.',
            'map_longitude.numeric' => 'Longitude peta harus berupa angka.',
            'map_longitude.between' => 'Longitude peta harus di antara -180 sampai 180.',
            'map_longitude.required_with' => 'Longitude wajib diisi bersama latitude.',
            ...PublicImageStorage::validationMessages('logo', 'remove_logo'),
            ...PublicImageStorage::validationMessages('hero_image', 'remove_hero_image'),
            ...PublicImageStorage::validationMessages('history_image', 'remove_history_image'),
        ];
    }
}
