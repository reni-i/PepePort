<?php

namespace App\Models;

use App\Enums\UmkmVerificationStatus;
use App\Observers\PublicUmkmObserver;
use App\Services\Media\PublicImageStorage;
use Carbon\CarbonInterface;
use Database\Factories\UmkmFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string $category
 * @property string|null $short_description
 * @property string|null $description
 * @property string|null $address
 * @property string|null $google_maps_url
 * @property string|null $image_path
 * @property string|null $image_attribution
 * @property string|null $image_source_url
 * @property bool $is_image_illustration
 * @property string|null $source_contact
 * @property string|null $public_contact
 * @property string|null $social_url
 * @property bool $is_contact_public
 * @property string $discovery_source
 * @property string|null $source_url
 * @property UmkmVerificationStatus $verification_status
 * @property bool $village_area_verified
 * @property string|null $confirmation_note
 * @property CarbonInterface|null $source_checked_at
 * @property bool $is_active
 * @property bool $is_featured
 * @property int $sort_order
 * @property int|null $verified_by
 * @property CarbonInterface|null $verified_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface|null $deleted_at
 */
#[ObservedBy(PublicUmkmObserver::class)]
#[Fillable([
    'name',
    'slug',
    'category',
    'short_description',
    'description',
    'address',
    'google_maps_url',
    'image_attribution',
    'image_source_url',
    'is_image_illustration',
    'source_contact',
    'public_contact',
    'social_url',
    'is_contact_public',
    'discovery_source',
    'source_url',
    'confirmation_note',
    'source_checked_at',
    'is_featured',
    'sort_order',
])]
#[Hidden([
    'source_contact',
    'confirmation_note',
    'source_url',
    'source_checked_at',
    'verified_by',
    'verified_at',
    'created_by',
    'updated_by',
])]
class Umkm extends Model
{
    /** @use HasFactory<UmkmFactory> */
    use HasFactory, SoftDeletes;

    public const CATEGORY_FOOD_BEVERAGE = 'Makanan dan Minuman';

    public const CATEGORY_CRAFT = 'Kerajinan';

    public const CATEGORY_AGRICULTURE = 'Produk Pertanian';

    public const CATEGORY_FISHERY = 'Perikanan & Olahan';

    public const CATEGORY_FASHION = 'Fashion';

    public const CATEGORY_SERVICE = 'Jasa';

    public const CATEGORY_GROCERY = 'Toko & Sembako';

    public const DISCOVERY_GOOGLE_MAPS = 'google_maps';

    public const DISCOVERY_PUBLIC_WEB_INDEX = 'public_web_index';

    public const DISCOVERY_ACADEMIC_PUBLICATION = 'academic_publication';

    public const DISCOVERY_VILLAGE_GOVERNMENT = 'village_government';

    public const DISCOVERY_MANUAL_ADMIN = 'manual_admin';

    /**
     * @var list<string>
     */
    public const CATEGORIES = [
        self::CATEGORY_FOOD_BEVERAGE,
        self::CATEGORY_CRAFT,
        self::CATEGORY_AGRICULTURE,
        self::CATEGORY_FISHERY,
        self::CATEGORY_FASHION,
        self::CATEGORY_SERVICE,
        self::CATEGORY_GROCERY,
    ];

    /**
     * @var list<string>
     */
    public const DISCOVERY_SOURCES = [
        self::DISCOVERY_GOOGLE_MAPS,
        self::DISCOVERY_PUBLIC_WEB_INDEX,
        self::DISCOVERY_ACADEMIC_PUBLICATION,
        self::DISCOVERY_VILLAGE_GOVERNMENT,
        self::DISCOVERY_MANUAL_ADMIN,
    ];

    protected $table = 'umkms';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_contact_public' => false,
        'is_image_illustration' => false,
        'verification_status' => UmkmVerificationStatus::Candidate->value,
        'village_area_verified' => false,
        'is_active' => false,
        'is_featured' => false,
        'sort_order' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_contact_public' => 'boolean',
            'is_image_illustration' => 'boolean',
            'verification_status' => UmkmVerificationStatus::class,
            'village_area_verified' => 'boolean',
            'source_checked_at' => 'datetime',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * Scope khusus data kandidat hasil penelusuran awal.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeCandidates(Builder $query): Builder
    {
        return $query->where('verification_status', UmkmVerificationStatus::Candidate);
    }

    /**
     * Scope data yang sedang menunggu konfirmasi pemilik atau pemerintah desa.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePendingConfirmation(Builder $query): Builder
    {
        return $query->where('verification_status', UmkmVerificationStatus::PendingConfirmation);
    }

    /**
     * Scope seluruh entri UMKM yang sudah berstatus terverifikasi.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('verification_status', UmkmVerificationStatus::Verified);
    }

    /**
     * Scope ketat untuk data yang memenuhi seluruh syarat penayangan publik.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query
            ->where('verification_status', UmkmVerificationStatus::Verified)
            ->where('is_active', true)
            ->where('village_area_verified', true);
    }

    public function isVerified(): bool
    {
        return $this->verification_status === UmkmVerificationStatus::Verified;
    }

    public function isCandidate(): bool
    {
        return $this->verification_status === UmkmVerificationStatus::Candidate;
    }

    public function isPubliclyVisible(): bool
    {
        return $this->isVerified() && $this->is_active && $this->village_area_verified;
    }

    /**
     * Mengembalikan kontak publik hanya jika usaha layak tayang dan diizinkan pemiliknya.
     */
    public function visiblePublicContact(): ?string
    {
        if (! $this->isPubliclyVisible() || ! $this->is_contact_public) {
            return null;
        }

        if (! is_string($this->public_contact) || trim($this->public_contact) === '') {
            return null;
        }

        return trim($this->public_contact);
    }

    /**
     * Tindakan eksplisit untuk menandai UMKM sebagai terverifikasi resmi.
     */
    public function markAsVerified(?User $verifier = null, bool $activate = true): bool
    {
        $this->verification_status = UmkmVerificationStatus::Verified;
        $this->is_active = $activate;
        $this->verified_by = $verifier?->id;
        $this->verified_at = now();
        $this->updated_by = $verifier?->id;

        return $this->save();
    }

    /**
     * Tindakan eksplisit memindahkan kandidat ke status menunggu konfirmasi.
     */
    public function markAsPendingConfirmation(?User $actor = null, ?string $note = null): bool
    {
        $this->verification_status = UmkmVerificationStatus::PendingConfirmation;
        $this->is_active = false;
        $this->verified_by = null;
        $this->verified_at = null;
        $this->updated_by = $actor?->id;

        if ($note !== null) {
            $this->confirmation_note = $note;
        }

        return $this->save();
    }

    /**
     * Tindakan eksplisit menandai UMKM tidak aktif atau tidak valid.
     */
    public function markAsInactiveOrInvalid(?User $actor = null, ?string $note = null): bool
    {
        $this->verification_status = UmkmVerificationStatus::InactiveOrInvalid;
        $this->is_active = false;
        $this->verified_by = null;
        $this->verified_at = null;
        $this->updated_by = $actor?->id;

        if ($note !== null) {
            $this->confirmation_note = $note;
        }

        return $this->save();
    }

    /**
     * Terapkan status aman saat UMKM dipulihkan dari arsip terhapus.
     */
    public function applySafePostRestoreState(?User $actor = null): void
    {
        if ($this->verification_status === UmkmVerificationStatus::Verified) {
            $this->verification_status = UmkmVerificationStatus::PendingConfirmation;
        }

        $this->is_active = false;
        $this->verified_by = null;
        $this->verified_at = null;
        $this->updated_by = $actor?->id;
    }

    public function hasCompleteData(): bool
    {
        $hasAddress = is_string($this->address) && trim($this->address) !== '';
        $hasSummary = (is_string($this->short_description) && trim($this->short_description) !== '')
            || (is_string($this->description) && trim($this->description) !== '');
        $hasSourceProof = (is_string($this->source_url) && trim($this->source_url) !== '')
            || (is_string($this->confirmation_note) && trim($this->confirmation_note) !== '');

        return (bool) $this->village_area_verified && $hasAddress && $hasSummary && $hasSourceProof;
    }

    /**
     * Susun payload aman untuk kebutuhan pratinjau atau integrasi katalog publik tanpa data internal.
     *
     * @return array{
     *     id: int,
     *     name: string,
     *     slug: string,
     *     category: string,
     *     short_description: string|null,
     *     description: string|null,
     *     address: string|null,
     *     google_maps_url: string|null,
     *     social_url: string|null,
     *     image_url: string|null,
     *     image_attribution: string|null,
     *     image_source_url: string|null,
     *     is_image_illustration: bool,
     *     is_featured: bool,
     *     public_contact: string|null,
     *     is_contact_public: bool,
     * }
     */
    public function toPublicCatalogArray(): array
    {
        $visibleContact = $this->visiblePublicContact();
        $imageUrl = is_string($this->image_path) && trim($this->image_path) !== ''
            ? app(PublicImageStorage::class)->url($this->image_path)
            : null;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'category' => $this->category,
            'short_description' => $this->short_description,
            'description' => $this->description,
            'address' => $this->address,
            'google_maps_url' => $this->google_maps_url,
            'social_url' => $this->social_url,
            'image_url' => $imageUrl,
            'image_attribution' => $imageUrl !== null ? $this->image_attribution : null,
            'image_source_url' => $imageUrl !== null ? $this->image_source_url : null,
            'is_image_illustration' => $imageUrl !== null && (bool) $this->is_image_illustration,
            'is_featured' => (bool) $this->is_featured,
            'public_contact' => $visibleContact,
            'is_contact_public' => $visibleContact !== null,
        ];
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
