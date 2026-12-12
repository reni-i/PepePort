<?php

namespace App\Services\Portal;

use App\Enums\PotentialActivityStatus;
use App\Models\VillageOfficial;
use App\Models\VillagePotential;
use App\Models\VillageProfile;
use App\Services\Media\PublicImageStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Menyediakan data publik portal dan profil desa dengan caching aman,
 * eager loading relasi terverifikasi, serta fallback statis saat data belum tersedia.
 *
 * @phpstan-type SharedPortalData array{
 *     portal_name: string,
 *     portal_tagline: string,
 *     logo_url: string|null,
 *     village_name: string,
 *     is_verified: bool,
 *     contact: array{
 *         office_address: string|null,
 *         service_hours: string|null,
 *         official_phone: string|null,
 *         official_email: string|null,
 *         official_instagram: string|null,
 *     },
 * }
 * @phpstan-type HomeProfileData array{
 *     portal_name: string,
 *     portal_tagline: string,
 *     village_name: string,
 *     hero_subtitle: string,
 *     hero_title: string,
 *     hero_description: string,
 *     hero_image_url: string|null,
 *     hero_image_caption: string|null,
 *     is_verified: bool,
 *     district_name: string|null,
 *     regency_name: string|null,
 *     province_name: string|null,
 *     area_size: string|null,
 *     population_summary: string|null,
 *     territory_divisions: string|null,
 *     service_hours: string|null,
 *     office_address: string|null,
 * }
 * @phpstan-type PublicVillageProfileData array{
 *     portal_name: string,
 *     village_name: string,
 *     profile_hero_subtitle: string,
 *     profile_hero_title: string,
 *     profile_hero_description: string,
 *     hero_image_url: string|null,
 *     hero_image_caption: string|null,
 *     is_verified: bool,
 *     district_name: string|null,
 *     regency_name: string|null,
 *     province_name: string|null,
 *     region_code: string|null,
 *     postal_code: string|null,
 *     area_size: string|null,
 *     population_summary: string|null,
 *     territory_divisions: string|null,
 *     history_title: string|null,
 *     history_paragraphs: list<string>,
 *     history_image_url: string|null,
 *     vision_text: string|null,
 *     missions: list<array{code: string, title: string, description: string}>,
 *     public_facilities: list<array{name: string, status: string}>,
 *     office_address: string|null,
 *     service_hours: string|null,
 *     official_phone: string|null,
 *     official_email: string|null,
 *     official_instagram: string|null,
 *     map_latitude: string|null,
 *     map_longitude: string|null,
 * }
 * @phpstan-type PublicOfficialItem array{
 *     id: int,
 *     name: string|null,
 *     role_title: string,
 *     category: string,
 *     scope: string|null,
 *     photo_url: string|null,
 *     sort_order: int,
 * }
 * @phpstan-type PublicPotentialItem array{
 *     id: int,
 *     title: string,
 *     tag: string,
 *     description: string,
 *     image_url: string|null,
 *     link_url: string|null,
 *     link_label: string|null,
 *     activity_status: string,
 *     activity_status_label: string,
 *     is_historical: bool,
 *     data_year: int|null,
 *     publication_year: int|null,
 *     source_name: string|null,
 *     source_type: string|null,
 *     source_type_label: string|null,
 *     source_url: string|null,
 *     sort_order: int,
 * }
 * @phpstan-type KnowledgeOfficialItem array{
 *     id: int,
 *     name: string,
 *     role_title: string,
 *     category: string,
 *     scope: string|null,
 * }
 * @phpstan-type KnowledgePotentialItem array{
 *     id: int,
 *     title: string,
 *     tag: string,
 *     description: string,
 *     link_url: string|null,
 *     link_label: string|null,
 *     activity_status: string,
 *     data_year: int,
 *     publication_year: int|null,
 *     source_name: string,
 *     source_type: string,
 *     source_type_label: string,
 *     source_url: string|null,
 * }
 * @phpstan-type ProfilePageData array{
 *     villageProfile: PublicVillageProfileData,
 *     officials: list<PublicOfficialItem>,
 *     potentials: list<PublicPotentialItem>,
 * }
 * @phpstan-type PublicPortalPayload array{
 *     shared: SharedPortalData,
 *     home: HomeProfileData,
 *     profile_page: ProfilePageData,
 * }
 */
class PublicVillageProfileService
{
    public const CACHE_KEY = 'portal.public_village_profile';

    private const CACHE_TTL_SECONDS = 3600;

    private const DEFAULT_PORTAL_NAME = 'PepePort';

    private const DEFAULT_PORTAL_TAGLINE = 'Smart Digital Village Portal';

    private const DEFAULT_VILLAGE_NAME = 'Desa Pepe';

    private const DEFAULT_HERO_SUBTITLE = 'Desa Pepe — Smart Digital Village Portal';

    private const DEFAULT_HERO_TITLE = 'Satu Portal, Beragam Kemudahan untuk Warga Desa Pepe.';

    private const DEFAULT_HERO_DESCRIPTION = 'Akses informasi desa, layanan administrasi, dan produk UMKM dengan lebih mudah melalui satu platform digital.';

    private const DEFAULT_HERO_CAPTION = 'Foto latar belakang merupakan ilustrasi lanskap pedesaan (placeholder).';

    private const DEFAULT_PROFILE_HERO_SUBTITLE = 'PROFIL DESA PEPE';

    private const DEFAULT_PROFILE_HERO_TITLE = 'Mengenal Lebih Dekat Desa Pepe';

    private const DEFAULT_PROFILE_HERO_DESCRIPTION = 'Mengenal kehidupan masyarakat, nilai kebersamaan, tata kelola pemerintahan, serta potensi lokal Desa Pepe yang kini terhubung dalam satu portal informasi dan layanan digital.';

    public function __construct(public PublicImageStorage $imageStorage) {}

    /**
     * Ambil data shared props portal untuk Navbar dan Footer di seluruh halaman.
     *
     * @return SharedPortalData
     */
    public function getSharedPortalProps(): array
    {
        return $this->getPublicData()['shared'];
    }

    /**
     * Ambil data yang diperlukan oleh halaman Beranda (/).
     *
     * @return HomeProfileData
     */
    public function getHomeProps(): array
    {
        return $this->getPublicData()['home'];
    }

    /**
     * Ambil data lengkap untuk halaman Profil Desa (/profil-desa).
     *
     * @return ProfilePageData
     */
    public function getVillageProfileProps(): array
    {
        return $this->getPublicData()['profile_page'];
    }

    /**
     * Ambil snapshot langsung (tanpa cache) profil, perangkat, dan potensi desa terverifikasi
     * untuk pembentukan basis pengetahuan dinamis PepeBot.
     *
     * @return array{
     *     profile_available: bool,
     *     profile: VillageProfile|null,
     *     officials_available: bool,
     *     officials: list<KnowledgeOfficialItem>,
     *     potentials_available: bool,
     *     active_potentials: list<KnowledgePotentialItem>,
     *     historical_potentials: list<KnowledgePotentialItem>,
     * }
     */
    public function getKnowledgeBaseSnapshot(): array
    {
        $profileAvailable = true;
        $profile = null;

        try {
            $profile = VillageProfile::query()->orderBy('id')->first();
        } catch (Throwable $exception) {
            $profileAvailable = false;
            Log::warning('Failed to read village profile snapshot for PepeBot.', [
                'exception' => $exception::class,
            ]);
        }

        $officialsAvailable = true;
        $officials = [];
        $potentialsAvailable = true;
        $activePotentials = [];
        $historicalPotentials = [];

        if (! $profileAvailable) {
            return [
                'profile_available' => false,
                'profile' => null,
                'officials_available' => false,
                'officials' => [],
                'potentials_available' => false,
                'active_potentials' => [],
                'historical_potentials' => [],
            ];
        }

        if ($profile === null || ! $profile->is_verified) {
            return [
                'profile_available' => true,
                'profile' => $profile,
                'officials_available' => true,
                'officials' => [],
                'potentials_available' => true,
                'active_potentials' => [],
                'historical_potentials' => [],
            ];
        }

        try {
            $officialRecords = VillageOfficial::query()
                ->select([
                    'id',
                    'village_profile_id',
                    'name',
                    'role_title',
                    'category',
                    'scope',
                    'photo_path',
                    'sort_order',
                ])
                ->where('village_profile_id', $profile->id)
                ->publiclyEligible()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            foreach ($officialRecords as $officialRecord) {
                $public = $officialRecord->toPublicArray();

                if ($public['name'] === null) {
                    continue;
                }

                $officials[] = [
                    'id' => $public['id'],
                    'name' => $public['name'],
                    'role_title' => $public['role_title'],
                    'category' => $public['category'],
                    'scope' => $public['scope'],
                ];
            }
        } catch (Throwable $exception) {
            $officialsAvailable = false;
            Log::warning('Failed to read village officials snapshot for PepeBot.', [
                'exception' => $exception::class,
            ]);
        }

        try {
            $activeRecords = VillagePotential::query()
                ->select([
                    'id',
                    'village_profile_id',
                    'title',
                    'tag',
                    'description',
                    'image_path',
                    'link_url',
                    'link_label',
                    'data_year',
                    'publication_year',
                    'source_name',
                    'source_type',
                    'source_url',
                    'activity_status',
                    'sort_order',
                ])
                ->where('village_profile_id', $profile->id)
                ->activeConfirmedPubliclyEligible()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            foreach ($activeRecords as $record) {
                $mapped = $this->mapPotentialKnowledgeItem($record);

                if ($mapped !== null) {
                    $activePotentials[] = $mapped;
                }
            }

            $historicalRecords = VillagePotential::query()
                ->select([
                    'id',
                    'village_profile_id',
                    'title',
                    'tag',
                    'description',
                    'image_path',
                    'link_url',
                    'link_label',
                    'data_year',
                    'publication_year',
                    'source_name',
                    'source_type',
                    'source_url',
                    'activity_status',
                    'sort_order',
                ])
                ->where('village_profile_id', $profile->id)
                ->historicalPubliclyEligible()
                ->orderByDesc('data_year')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            foreach ($historicalRecords as $record) {
                $mapped = $this->mapPotentialKnowledgeItem($record);

                if ($mapped !== null) {
                    $historicalPotentials[] = $mapped;
                }
            }
        } catch (Throwable $exception) {
            $potentialsAvailable = false;
            Log::warning('Failed to read village potentials snapshot for PepeBot.', [
                'exception' => $exception::class,
            ]);
        }

        return [
            'profile_available' => $profileAvailable,
            'profile' => $profile,
            'officials_available' => $officialsAvailable,
            'officials' => $officials,
            'potentials_available' => $potentialsAvailable,
            'active_potentials' => $activePotentials,
            'historical_potentials' => $historicalPotentials,
        ];
    }

    /**
     * Hapus cache data publik portal agar perubahan admin segera tercermin.
     */
    public function clearCache(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable $exception) {
            Log::warning('Failed to clear public village profile cache.', [
                'exception' => $exception::class,
            ]);
        }
    }

    /**
     * @return PublicPortalPayload
     */
    protected function getPublicData(): array
    {
        try {
            return Cache::remember(
                self::CACHE_KEY,
                now()->addSeconds(self::CACHE_TTL_SECONDS),
                fn (): array => $this->loadFromDatabase(),
            );
        } catch (Throwable $exception) {
            Log::warning('Failed to resolve public village profile via cache; trying database directly.', [
                'exception' => $exception::class,
            ]);
        }

        try {
            return $this->loadFromDatabase();
        } catch (Throwable $exception) {
            Log::warning('Failed to load public village profile from database; using default fallback.', [
                'exception' => $exception::class,
            ]);

            return $this->buildPayload(null);
        }
    }

    /**
     * @return PublicPortalPayload
     */
    protected function loadFromDatabase(): array
    {
        $profile = VillageProfile::query()
            ->orderBy('id')
            ->first();

        if ($profile !== null && $profile->is_verified) {
            $officials = VillageOfficial::query()
                ->select([
                    'id',
                    'village_profile_id',
                    'name',
                    'role_title',
                    'category',
                    'scope',
                    'photo_path',
                    'sort_order',
                ])
                ->where('village_profile_id', $profile->id)
                ->publiclyEligible()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            $potentials = VillagePotential::query()
                ->select([
                    'id',
                    'village_profile_id',
                    'title',
                    'tag',
                    'description',
                    'image_path',
                    'link_url',
                    'link_label',
                    'data_year',
                    'publication_year',
                    'source_name',
                    'source_type',
                    'source_url',
                    'activity_status',
                    'sort_order',
                ])
                ->where('village_profile_id', $profile->id)
                ->where(static function (Builder $subQuery): void {
                    $subQuery->where(static function (Builder $activeQuery): void {
                        $activeQuery->activeConfirmedPubliclyEligible();
                    })->orWhere(static function (Builder $historicalQuery): void {
                        $historicalQuery->historicalPubliclyEligible();
                    });
                })
                ->orderByRaw('CASE WHEN activity_status = ? THEN 0 ELSE 1 END', [PotentialActivityStatus::ActiveConfirmed->value])
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            $profile->setRelation('officials', $officials);
            $profile->setRelation('potentials', $potentials);
        }

        return $this->buildPayload($profile);
    }

    /**
     * @return PublicPortalPayload
     */
    private function buildPayload(?VillageProfile $profile): array
    {
        $portalName = self::DEFAULT_PORTAL_NAME;
        $portalTagline = self::DEFAULT_PORTAL_TAGLINE;
        $villageName = self::DEFAULT_VILLAGE_NAME;
        $logoUrl = null;
        $heroSubtitle = self::DEFAULT_HERO_SUBTITLE;
        $heroTitle = self::DEFAULT_HERO_TITLE;
        $heroDescription = self::DEFAULT_HERO_DESCRIPTION;
        $heroImageUrl = null;
        $heroImageCaption = self::DEFAULT_HERO_CAPTION;
        $profileHeroSubtitle = self::DEFAULT_PROFILE_HERO_SUBTITLE;
        $profileHeroTitle = self::DEFAULT_PROFILE_HERO_TITLE;
        $profileHeroDescription = self::DEFAULT_PROFILE_HERO_DESCRIPTION;
        $isVerified = false;
        $verifiedProfile = null;

        if ($profile !== null) {
            $portalName = $this->cleanString($profile->portal_name) ?? self::DEFAULT_PORTAL_NAME;
            $portalTagline = $this->cleanString($profile->portal_tagline) ?? self::DEFAULT_PORTAL_TAGLINE;
            $villageName = $this->cleanString($profile->village_name) ?? self::DEFAULT_VILLAGE_NAME;
            $logoUrl = $this->imageStorage->url($profile->logo_path);
            $heroSubtitle = $this->cleanString($profile->hero_subtitle) ?? self::DEFAULT_HERO_SUBTITLE;
            $heroTitle = $this->cleanString($profile->hero_title) ?? self::DEFAULT_HERO_TITLE;
            $heroDescription = $this->cleanString($profile->hero_description) ?? self::DEFAULT_HERO_DESCRIPTION;
            $heroImageUrl = $this->imageStorage->url($profile->hero_image_path);
            $heroImageCaption = $this->cleanString($profile->hero_image_caption) ?? self::DEFAULT_HERO_CAPTION;
            $profileHeroSubtitle = $this->cleanString($profile->profile_hero_subtitle) ?? self::DEFAULT_PROFILE_HERO_SUBTITLE;
            $profileHeroTitle = $this->cleanString($profile->profile_hero_title) ?? self::DEFAULT_PROFILE_HERO_TITLE;
            $profileHeroDescription = $this->cleanString($profile->profile_hero_description) ?? self::DEFAULT_PROFILE_HERO_DESCRIPTION;

            if ($profile->is_verified) {
                $isVerified = true;
                $verifiedProfile = $profile;
            }
        }

        // Informasi resmi institusional hanya dipublikasikan apabila profil sudah terverifikasi.
        $districtName = $verifiedProfile !== null ? $this->cleanString($verifiedProfile->district_name) : null;
        $regencyName = $verifiedProfile !== null ? $this->cleanString($verifiedProfile->regency_name) : null;
        $provinceName = $verifiedProfile !== null ? $this->cleanString($verifiedProfile->province_name) : null;
        $regionCode = $verifiedProfile !== null ? $this->cleanString($verifiedProfile->region_code) : null;
        $postalCode = $verifiedProfile !== null ? $this->cleanString($verifiedProfile->postal_code) : null;
        $areaSize = $verifiedProfile !== null ? $this->cleanString($verifiedProfile->area_size) : null;
        $populationSummary = $verifiedProfile !== null ? $this->cleanString($verifiedProfile->population_summary) : null;
        $territoryDivisions = $verifiedProfile !== null ? $this->cleanString($verifiedProfile->territory_divisions) : null;
        $historyTitle = $verifiedProfile !== null ? $this->cleanString($verifiedProfile->history_title) : null;
        $historyParagraphs = $verifiedProfile !== null ? $this->normalizeParagraphs($verifiedProfile->history_paragraphs) : [];
        $historyImageUrl = $verifiedProfile !== null ? $this->imageStorage->url($verifiedProfile->history_image_path) : null;
        $visionText = $verifiedProfile !== null ? $this->cleanString($verifiedProfile->vision_text) : null;
        $missions = $verifiedProfile !== null ? $this->normalizeMissions($verifiedProfile->missions) : [];
        $publicFacilities = $verifiedProfile !== null ? $this->normalizeFacilities($verifiedProfile->public_facilities) : [];
        $officeAddress = $verifiedProfile !== null ? $this->cleanString($verifiedProfile->office_address) : null;
        $serviceHours = $verifiedProfile !== null ? $this->cleanString($verifiedProfile->service_hours) : null;
        $officialPhone = $verifiedProfile !== null ? $this->cleanString($verifiedProfile->official_phone) : null;
        $officialEmail = $verifiedProfile !== null ? $this->cleanString($verifiedProfile->official_email) : null;
        $officialInstagram = $verifiedProfile !== null ? $this->cleanString($verifiedProfile->official_instagram) : null;
        $mapLatitude = $verifiedProfile !== null && $verifiedProfile->map_latitude !== null
            ? (string) $verifiedProfile->map_latitude
            : null;
        $mapLongitude = $verifiedProfile !== null && $verifiedProfile->map_longitude !== null
            ? (string) $verifiedProfile->map_longitude
            : null;

        /** @var list<PublicOfficialItem> $officials */
        $officials = [];

        if ($verifiedProfile !== null) {
            foreach ($verifiedProfile->officials as $official) {
                $publicOfficial = $official->toPublicArray();

                $officials[] = [
                    'id' => $publicOfficial['id'],
                    'name' => $publicOfficial['name'],
                    'role_title' => $publicOfficial['role_title'],
                    'category' => $publicOfficial['category'],
                    'scope' => $publicOfficial['scope'],
                    'photo_url' => $this->imageStorage->url($publicOfficial['photo_path']),
                    'sort_order' => $publicOfficial['sort_order'],
                ];
            }
        }

        /** @var list<PublicPotentialItem> $potentials */
        $potentials = [];

        if ($verifiedProfile !== null) {
            foreach ($verifiedProfile->potentials as $potential) {
                $publicPotential = $potential->toPublicArray();

                $potentials[] = [
                    'id' => $publicPotential['id'],
                    'title' => $publicPotential['title'],
                    'tag' => $publicPotential['tag'],
                    'description' => $publicPotential['description'],
                    'image_url' => $this->imageStorage->url($publicPotential['image_path']),
                    'link_url' => $publicPotential['link_url'],
                    'link_label' => $publicPotential['link_label'],
                    'activity_status' => $publicPotential['activity_status'],
                    'activity_status_label' => $potential->activity_status->label(),
                    'is_historical' => $potential->isHistorical(),
                    'data_year' => $publicPotential['data_year'],
                    'publication_year' => $publicPotential['publication_year'],
                    'source_name' => $publicPotential['source_name'],
                    'source_type' => $publicPotential['source_type'],
                    'source_type_label' => $potential->source_type?->label(),
                    'source_url' => $publicPotential['source_url'],
                    'sort_order' => $publicPotential['sort_order'],
                ];
            }
        }

        return [
            'shared' => [
                'portal_name' => $portalName,
                'portal_tagline' => $portalTagline,
                'logo_url' => $logoUrl,
                'village_name' => $villageName,
                'is_verified' => $isVerified,
                'contact' => [
                    'office_address' => $officeAddress,
                    'service_hours' => $serviceHours,
                    'official_phone' => $officialPhone,
                    'official_email' => $officialEmail,
                    'official_instagram' => $officialInstagram,
                ],
            ],
            'home' => [
                'portal_name' => $portalName,
                'portal_tagline' => $portalTagline,
                'village_name' => $villageName,
                'hero_subtitle' => $heroSubtitle,
                'hero_title' => $heroTitle,
                'hero_description' => $heroDescription,
                'hero_image_url' => $heroImageUrl,
                'hero_image_caption' => $heroImageCaption,
                'is_verified' => $isVerified,
                'district_name' => $districtName,
                'regency_name' => $regencyName,
                'province_name' => $provinceName,
                'area_size' => $areaSize,
                'population_summary' => $populationSummary,
                'territory_divisions' => $territoryDivisions,
                'service_hours' => $serviceHours,
                'office_address' => $officeAddress,
            ],
            'profile_page' => [
                'villageProfile' => [
                    'portal_name' => $portalName,
                    'village_name' => $villageName,
                    'profile_hero_subtitle' => $profileHeroSubtitle,
                    'profile_hero_title' => $profileHeroTitle,
                    'profile_hero_description' => $profileHeroDescription,
                    'hero_image_url' => $heroImageUrl,
                    'hero_image_caption' => $heroImageUrl !== null ? $heroImageCaption : null,
                    'is_verified' => $isVerified,
                    'district_name' => $districtName,
                    'regency_name' => $regencyName,
                    'province_name' => $provinceName,
                    'region_code' => $regionCode,
                    'postal_code' => $postalCode,
                    'area_size' => $areaSize,
                    'population_summary' => $populationSummary,
                    'territory_divisions' => $territoryDivisions,
                    'history_title' => $historyTitle,
                    'history_paragraphs' => $historyParagraphs,
                    'history_image_url' => $historyImageUrl,
                    'vision_text' => $visionText,
                    'missions' => $missions,
                    'public_facilities' => $publicFacilities,
                    'office_address' => $officeAddress,
                    'service_hours' => $serviceHours,
                    'official_phone' => $officialPhone,
                    'official_email' => $officialEmail,
                    'official_instagram' => $officialInstagram,
                    'map_latitude' => $mapLatitude,
                    'map_longitude' => $mapLongitude,
                ],
                'officials' => $officials,
                'potentials' => $potentials,
            ],
        ];
    }

    private function cleanString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }

    /**
     * @return list<string>
     */
    private function normalizeParagraphs(mixed $paragraphs): array
    {
        if (! is_array($paragraphs)) {
            return [];
        }

        $result = [];

        foreach ($paragraphs as $paragraph) {
            $cleaned = $this->cleanString($paragraph);

            if ($cleaned !== null) {
                $result[] = $cleaned;
            }
        }

        return $result;
    }

    /**
     * @return list<array{code: string, title: string, description: string}>
     */
    private function normalizeMissions(mixed $missions): array
    {
        if (! is_array($missions)) {
            return [];
        }

        $result = [];

        foreach ($missions as $index => $mission) {
            if (! is_array($mission)) {
                continue;
            }

            $title = $this->cleanString($mission['title'] ?? null);
            $description = $this->cleanString($mission['description'] ?? null);

            if ($title === null && $description === null) {
                continue;
            }

            $code = $this->cleanString($mission['code'] ?? null)
                ?? str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);

            $result[] = [
                'code' => $code,
                'title' => $title ?? '',
                'description' => $description ?? '',
            ];
        }

        return $result;
    }

    /**
     * @return list<array{name: string, status: string}>
     */
    private function normalizeFacilities(mixed $facilities): array
    {
        if (! is_array($facilities)) {
            return [];
        }

        $result = [];

        foreach ($facilities as $facility) {
            if (! is_array($facility)) {
                continue;
            }

            $name = $this->cleanString($facility['name'] ?? null);
            $status = $this->cleanString($facility['status'] ?? null);

            if ($name === null && $status === null) {
                continue;
            }

            $result[] = [
                'name' => $name ?? '',
                'status' => $status ?? '',
            ];
        }

        return $result;
    }

    /**
     * @return KnowledgePotentialItem|null
     */
    private function mapPotentialKnowledgeItem(VillagePotential $potential): ?array
    {
        $public = $potential->toPublicArray();
        $sourceType = $potential->source_type;

        if ($public['data_year'] === null || $public['source_name'] === null || $sourceType === null) {
            return null;
        }

        return [
            'id' => $public['id'],
            'title' => $public['title'],
            'tag' => $public['tag'],
            'description' => $public['description'],
            'link_url' => $public['link_url'],
            'link_label' => $public['link_label'],
            'activity_status' => $public['activity_status'],
            'data_year' => $public['data_year'],
            'publication_year' => $public['publication_year'],
            'source_name' => $public['source_name'],
            'source_type' => $sourceType->value,
            'source_type_label' => $sourceType->label(),
            'source_url' => $public['source_url'],
        ];
    }
}
