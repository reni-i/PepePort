<?php

namespace App\Models;

use App\Observers\PublicVillageServiceObserver;
use Carbon\CarbonInterface;
use Database\Factories\VillageServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string $category
 * @property string $service_channel
 * @property string $short_description
 * @property string $description
 * @property list<string> $requirements
 * @property list<array{label: string, requirement_type: string, condition_note: string|null}>|null $requirement_items
 * @property list<string> $procedures
 * @property string|null $estimated_duration
 * @property string|null $fee_information
 * @property string|null $additional_info
 * @property list<string>|null $special_notes
 * @property string|null $external_url
 * @property bool $is_featured
 * @property int $sort_order
 * @property bool $is_active
 * @property bool $is_verified
 * @property int|null $verified_by
 * @property CarbonInterface|null $verified_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface|null $deleted_at
 */
#[ObservedBy([PublicVillageServiceObserver::class])]
#[Fillable([
    'title',
    'slug',
    'category',
    'service_channel',
    'short_description',
    'description',
    'requirements',
    'requirement_items',
    'procedures',
    'estimated_duration',
    'fee_information',
    'additional_info',
    'special_notes',
    'external_url',
    'is_featured',
    'sort_order',
    'is_active',
])]
class VillageService extends Model
{
    /** @use HasFactory<VillageServiceFactory> */
    use HasFactory, SoftDeletes;

    public const CATEGORY_POPULATION = 'Administrasi Kependudukan';

    public const CATEGORY_CERTIFICATE = 'Surat Keterangan';

    public const CATEGORY_GENERAL = 'Administrasi Umum';

    public const CATEGORY_SOCIAL = 'Pelayanan Sosial';

    public const CATEGORY_EMPOWERMENT = 'Pemberdayaan Masyarakat';

    public const CHANNEL_KANTOR_DESA = 'kantor_desa';

    public const CHANNEL_PLAVON = 'plavon';

    public const PLAVON_URL = 'https://plavon.sidoarjokab.go.id/';

    public const REQUIREMENT_TYPE_MANDATORY = 'wajib';

    public const REQUIREMENT_TYPE_OPTIONAL = 'opsional';

    public const REQUIREMENT_TYPE_CONDITIONAL = 'bersyarat';

    /**
     * @var list<string>
     */
    public const CATEGORIES = [
        self::CATEGORY_POPULATION,
        self::CATEGORY_CERTIFICATE,
        self::CATEGORY_GENERAL,
        self::CATEGORY_SOCIAL,
        self::CATEGORY_EMPOWERMENT,
    ];

    /**
     * @var list<string>
     */
    public const CHANNELS = [
        self::CHANNEL_KANTOR_DESA,
        self::CHANNEL_PLAVON,
    ];

    /**
     * @var list<string>
     */
    public const REQUIREMENT_TYPES = [
        self::REQUIREMENT_TYPE_MANDATORY,
        self::REQUIREMENT_TYPE_OPTIONAL,
        self::REQUIREMENT_TYPE_CONDITIONAL,
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'service_channel' => self::CHANNEL_KANTOR_DESA,
        'is_featured' => false,
        'sort_order' => 0,
        'is_active' => true,
        'is_verified' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requirements' => 'array',
            'requirement_items' => 'array',
            'procedures' => 'array',
            'special_notes' => 'array',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'is_verified' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<VillageServiceSubService, $this>
     */
    public function subServices(): HasMany
    {
        return $this->hasMany(VillageServiceSubService::class, 'village_service_id')
            ->orderBy('sort_order')
            ->orderBy('id');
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
