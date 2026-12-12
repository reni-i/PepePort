<?php

namespace App\Models;

use App\Observers\PublicVillageProfileObserver;
use Carbon\CarbonInterface;
use Database\Factories\VillageProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $portal_name
 * @property string $portal_tagline
 * @property string|null $logo_path
 * @property string $hero_subtitle
 * @property string $hero_title
 * @property string $hero_description
 * @property string|null $hero_image_path
 * @property string|null $hero_image_caption
 * @property string $village_name
 * @property string|null $district_name
 * @property string|null $regency_name
 * @property string|null $province_name
 * @property string|null $region_code
 * @property string|null $postal_code
 * @property string|null $area_size
 * @property string|null $population_summary
 * @property string|null $territory_divisions
 * @property string|null $profile_hero_subtitle
 * @property string|null $profile_hero_title
 * @property string|null $profile_hero_description
 * @property string|null $history_title
 * @property list<string>|null $history_paragraphs
 * @property string|null $history_image_path
 * @property string|null $vision_text
 * @property list<array{code: string, title: string, description: string}>|null $missions
 * @property list<array{name: string, status: string}>|null $public_facilities
 * @property string|null $office_address
 * @property string|null $service_hours
 * @property string|null $official_phone
 * @property string|null $official_email
 * @property string|null $official_instagram
 * @property numeric-string|null $map_latitude
 * @property numeric-string|null $map_longitude
 * @property bool $is_verified
 * @property int|null $verified_by
 * @property CarbonInterface|null $verified_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[ObservedBy([PublicVillageProfileObserver::class])]
#[Fillable([
    'portal_name',
    'portal_tagline',
    'logo_path',
    'hero_subtitle',
    'hero_title',
    'hero_description',
    'hero_image_path',
    'hero_image_caption',
    'village_name',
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
    'history_paragraphs',
    'history_image_path',
    'vision_text',
    'missions',
    'public_facilities',
    'office_address',
    'service_hours',
    'official_phone',
    'official_email',
    'official_instagram',
    'map_latitude',
    'map_longitude',
])]
class VillageProfile extends Model
{
    /** @use HasFactory<VillageProfileFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'portal_name' => 'PepePort',
        'portal_tagline' => 'Smart Digital Village Portal',
        'village_name' => 'Desa Pepe',
        'is_verified' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'history_paragraphs' => 'array',
            'missions' => 'array',
            'public_facilities' => 'array',
            'map_latitude' => 'decimal:7',
            'map_longitude' => 'decimal:7',
            'is_verified' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<VillageOfficial, $this>
     */
    public function officials(): HasMany
    {
        return $this->hasMany(VillageOfficial::class, 'village_profile_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * @return HasMany<VillageOfficial, $this>
     */
    public function activeOfficials(): HasMany
    {
        return $this->officials()->where('is_active', true);
    }

    /**
     * @return HasMany<VillagePotential, $this>
     */
    public function potentials(): HasMany
    {
        return $this->hasMany(VillagePotential::class, 'village_profile_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * @return HasMany<VillagePotential, $this>
     */
    public function activePotentials(): HasMany
    {
        return $this->potentials()->where('is_active', true);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
