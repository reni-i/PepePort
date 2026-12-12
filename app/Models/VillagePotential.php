<?php

namespace App\Models;

use App\Enums\PotentialActivityStatus;
use App\Enums\PotentialSourceType;
use App\Observers\PublicVillageProfileObserver;
use Carbon\CarbonInterface;
use Database\Factories\VillagePotentialFactory;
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
 * @property int $village_profile_id
 * @property string $title
 * @property string $tag
 * @property string $description
 * @property string|null $image_path
 * @property string|null $link_url
 * @property string|null $link_label
 * @property int|null $data_year
 * @property int|null $publication_year
 * @property string|null $source_name
 * @property PotentialSourceType|null $source_type
 * @property string|null $source_url
 * @property PotentialActivityStatus $activity_status
 * @property string|null $confirmation_note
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
#[ObservedBy([PublicVillageProfileObserver::class])]
#[Fillable([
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
    'confirmation_note',
    'sort_order',
    'is_active',
])]
#[Hidden([
    'confirmation_note',
    'verified_by',
    'verified_at',
    'created_by',
    'updated_by',
    'deleted_at',
])]
class VillagePotential extends Model
{
    /** @use HasFactory<VillagePotentialFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'activity_status' => PotentialActivityStatus::PendingConfirmation->value,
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
            'data_year' => 'integer',
            'publication_year' => 'integer',
            'source_type' => PotentialSourceType::class,
            'activity_status' => PotentialActivityStatus::class,
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'is_verified' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * Daftar pelanggaran syarat sebelum potensi desa boleh ditandai terverifikasi resmi.
     *
     * @return array<string, string>
     */
    public function verificationErrors(): array
    {
        $errors = [];

        if ($this->trashed()) {
            $errors['deleted_at'] = 'Potensi desa berada di arsip terhapus. Pulihkan dan aktifkan terlebih dahulu sebelum memverifikasi.';
        }

        if (! $this->is_active) {
            $errors['is_active'] = 'Potensi desa berstatus nonaktif tidak dapat diverifikasi. Aktifkan data terlebih dahulu.';
        }

        if (trim($this->title) === '') {
            $errors['title'] = 'Judul potensi desa wajib diisi sebelum diverifikasi.';
        }

        if (trim($this->description) === '') {
            $errors['description'] = 'Deskripsi potensi desa wajib diisi sebelum diverifikasi.';
        }

        $status = $this->activity_status;

        if (! in_array($status, [
            PotentialActivityStatus::ActiveConfirmed,
            PotentialActivityStatus::Historical,
        ], true)) {
            $errors['activity_status'] = sprintf(
                'Potensi desa berstatus "%s" tidak dapat diverifikasi. Gunakan status Aktif Terkonfirmasi atau Data Historis dengan sumber serta tahun data lengkap.',
                $status->label(),
            );

            return $errors;
        }

        if ($this->data_year === null) {
            $errors['data_year'] = 'Tahun data wajib diisi sebelum memverifikasi potensi desa.';
        }

        if (! $this->source_type instanceof PotentialSourceType) {
            $errors['source_type'] = 'Jenis sumber informasi wajib dipilih sebelum memverifikasi potensi desa.';
        }

        if (! is_string($this->source_name) || trim($this->source_name) === '') {
            $errors['source_name'] = 'Nama sumber informasi wajib diisi sebelum memverifikasi potensi desa.';
        }

        return $errors;
    }

    /**
     * Tentukan apakah potensi desa memenuhi seluruh prasyarat untuk diverifikasi.
     */
    public function canBeVerified(): bool
    {
        return $this->verificationErrors() === [];
    }

    public function isHistorical(): bool
    {
        return $this->activity_status === PotentialActivityStatus::Historical;
    }

    /**
     * Tentukan apakah potensi memenuhi kelayakan sebagai potensi aktif terkonfirmasi.
     */
    public function isCurrentConfirmed(): bool
    {
        return $this->is_verified
            && $this->activity_status === PotentialActivityStatus::ActiveConfirmed
            && $this->canBeVerified();
    }

    /**
     * Tentukan apakah potensi memenuhi kelayakan sebagai arsip historis terverifikasi.
     */
    public function isVerifiedHistoricalArchive(): bool
    {
        return $this->is_verified
            && $this->activity_status === PotentialActivityStatus::Historical
            && $this->canBeVerified();
    }

    /**
     * Batasi query pada potensi aktif terkonfirmasi yang layak publikasi.
     *
     * @param  Builder<self>  $query
     */
    public function scopeActiveConfirmedPubliclyEligible(Builder $query): void
    {
        $this->applyBasePublicEligibilityScope($query)
            ->where('activity_status', PotentialActivityStatus::ActiveConfirmed->value);
    }

    /**
     * Batasi query pada arsip historis potensi desa terverifikasi dengan tahun data dan sumber lengkap.
     *
     * @param  Builder<self>  $query
     */
    public function scopeHistoricalPubliclyEligible(Builder $query): void
    {
        $this->applyBasePublicEligibilityScope($query)
            ->where('activity_status', PotentialActivityStatus::Historical->value);
    }

    /**
     * Kembalikan representasi field publik berdasarkan allowlist eksplisit tanpa catatan/audit internal.
     *
     * @return array{
     *     id: int,
     *     title: string,
     *     tag: string,
     *     description: string,
     *     image_path: string|null,
     *     link_url: string|null,
     *     link_label: string|null,
     *     activity_status: string,
     *     data_year: int|null,
     *     publication_year: int|null,
     *     source_name: string|null,
     *     source_type: string|null,
     *     source_url: string|null,
     *     sort_order: int,
     * }
     */
    public function toPublicArray(): array
    {
        $rawActivityStatus = $this->getAttribute('activity_status');
        $activityStatus = $rawActivityStatus instanceof PotentialActivityStatus
            ? $rawActivityStatus->value
            : PotentialActivityStatus::PendingConfirmation->value;

        return [
            'id' => (int) $this->id,
            'title' => trim((string) $this->title),
            'tag' => trim((string) $this->tag),
            'description' => trim((string) $this->description),
            'image_path' => $this->image_path,
            'link_url' => self::sanitizePublicLink($this->link_url, allowInternalPath: true),
            'link_label' => is_string($this->link_label) && trim($this->link_label) !== '' ? trim($this->link_label) : null,
            'activity_status' => $activityStatus,
            'data_year' => $this->data_year,
            'publication_year' => $this->publication_year,
            'source_name' => is_string($this->source_name) && trim($this->source_name) !== '' ? trim($this->source_name) : null,
            'source_type' => $this->source_type?->value,
            'source_url' => self::sanitizePublicLink($this->source_url, allowInternalPath: false),
            'sort_order' => (int) $this->sort_order,
        ];
    }

    /**
     * Validasi URL rujukan atau tautan sumber sebelum dipaparkan ke payload publik.
     */
    public static function sanitizePublicLink(?string $url, bool $allowInternalPath): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        $trimmed = trim($url);

        if ($trimmed === '') {
            return null;
        }

        if ($allowInternalPath && str_starts_with($trimmed, '/')) {
            if (str_starts_with($trimmed, '//') || str_starts_with($trimmed, '/\\') || preg_match('/\s/', $trimmed) === 1) {
                return null;
            }

            return $trimmed;
        }

        $scheme = parse_url($trimmed, PHP_URL_SCHEME);

        if (
            filter_var($trimmed, FILTER_VALIDATE_URL) !== false
            && is_string($scheme)
            && in_array(strtolower($scheme), ['http', 'https'], true)
        ) {
            return $trimmed;
        }

        return null;
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    private function applyBasePublicEligibilityScope(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where('is_verified', true)
            ->whereNotNull('title')
            ->whereRaw("TRIM(title) <> ''")
            ->whereNotNull('description')
            ->whereRaw("TRIM(description) <> ''")
            ->whereNotNull('data_year')
            ->whereNotNull('source_type')
            ->whereNotNull('source_name')
            ->whereRaw("TRIM(source_name) <> ''");
    }

    /**
     * @return BelongsTo<VillageProfile, $this>
     */
    public function villageProfile(): BelongsTo
    {
        return $this->belongsTo(VillageProfile::class, 'village_profile_id');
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
