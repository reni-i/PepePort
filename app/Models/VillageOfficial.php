<?php

namespace App\Models;

use App\Observers\PublicVillageProfileObserver;
use Carbon\CarbonInterface;
use Database\Factories\VillageOfficialFactory;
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
 * @property string|null $name
 * @property string $role_title
 * @property string $category
 * @property string|null $scope
 * @property string|null $photo_path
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
    'name',
    'role_title',
    'category',
    'scope',
    'photo_path',
    'sort_order',
    'is_active',
])]
#[Hidden([
    'verified_by',
    'verified_at',
    'created_by',
    'updated_by',
    'deleted_at',
])]
class VillageOfficial extends Model
{
    /** @use HasFactory<VillageOfficialFactory> */
    use HasFactory, SoftDeletes;

    public const CATEGORY_LEADERSHIP = 'pimpinan';

    public const CATEGORY_SECRETARIAT = 'sekretariat';

    public const CATEGORY_STAFF = 'pelaksana';

    /**
     * @var list<string>
     */
    public const CATEGORIES = [
        self::CATEGORY_LEADERSHIP,
        self::CATEGORY_SECRETARIAT,
        self::CATEGORY_STAFF,
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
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
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'is_verified' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * Periksa apakah nama pejabat sudah terisi (bukan null atau hanya spasi).
     */
    public function hasFilledName(): bool
    {
        return is_string($this->name) && trim($this->name) !== '';
    }

    /**
     * Daftar pelanggaran syarat sebelum perangkat desa boleh ditandai terverifikasi resmi.
     *
     * @return array<string, string>
     */
    public function verificationErrors(): array
    {
        $errors = [];

        if ($this->trashed()) {
            $errors['deleted_at'] = 'Data perangkat desa berada di arsip terhapus. Pulihkan dan aktifkan terlebih dahulu sebelum memverifikasi.';
        }

        if (! $this->is_active) {
            $errors['is_active'] = 'Perangkat desa yang nonaktif tidak dapat diverifikasi. Aktifkan data terlebih dahulu.';
        }

        if (! $this->hasFilledName()) {
            $errors['name'] = 'Nama pejabat wajib diisi (tidak boleh kosong atau hanya spasi) sebelum memverifikasi.';
        }

        if (trim($this->role_title) === '') {
            $errors['role_title'] = 'Nama jabatan wajib tersedia sebelum memverifikasi perangkat desa.';
        }

        if (! in_array($this->category, self::CATEGORIES, true)) {
            $errors['category'] = 'Kategori unsur pemerintahan tidak valid untuk diverifikasi.';
        }

        return $errors;
    }

    /**
     * Tentukan apakah perangkat desa memenuhi seluruh prasyarat untuk diverifikasi.
     */
    public function canBeVerified(): bool
    {
        return $this->verificationErrors() === [];
    }

    /**
     * Tentukan apakah perangkat desa memenuhi kelayakan dasar untuk publikasi dan PepeBot.
     */
    public function isPubliclyEligible(): bool
    {
        return $this->is_verified && $this->canBeVerified();
    }

    /**
     * Batasi query pada perangkat desa aktif, terverifikasi, dan memiliki nama valid.
     *
     * @param  Builder<self>  $query
     */
    public function scopePubliclyEligible(Builder $query): void
    {
        $query->where('is_active', true)
            ->where('is_verified', true)
            ->whereNotNull('name')
            ->whereRaw("TRIM(name) <> ''")
            ->whereNotNull('role_title')
            ->whereRaw("TRIM(role_title) <> ''")
            ->whereIn('category', self::CATEGORIES);
    }

    /**
     * Kembalikan representasi field publik berdasarkan allowlist eksplisit tanpa field audit/internal.
     *
     * @return array{
     *     id: int,
     *     name: string|null,
     *     role_title: string,
     *     category: string,
     *     scope: string|null,
     *     photo_path: string|null,
     *     sort_order: int,
     * }
     */
    public function toPublicArray(): array
    {
        $cleanName = is_string($this->name) && trim($this->name) !== '' ? trim($this->name) : null;
        $cleanScope = is_string($this->scope) && trim($this->scope) !== '' ? trim($this->scope) : null;

        return [
            'id' => (int) $this->id,
            'name' => $cleanName,
            'role_title' => trim((string) $this->role_title),
            'category' => (string) $this->category,
            'scope' => $cleanScope,
            'photo_path' => $this->photo_path,
            'sort_order' => (int) $this->sort_order,
        ];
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
