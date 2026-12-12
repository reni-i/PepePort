<?php

namespace App\Models;

use App\Enums\ServiceSubmissionStatus;
use Carbon\CarbonInterface;
use Database\Factories\ServiceSubmissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $submission_number
 * @property int|null $user_id
 * @property int|null $village_service_id
 * @property string $service_title_snapshot
 * @property string $service_slug_snapshot
 * @property string $service_category_snapshot
 * @property list<string> $service_requirements_snapshot
 * @property list<string> $service_procedures_snapshot
 * @property string $applicant_name
 * @property string $applicant_phone
 * @property string $applicant_address
 * @property string|null $purpose_notes
 * @property array<string, mixed> $form_payload
 * @property ServiceSubmissionStatus $status
 * @property string|null $admin_notes
 * @property CarbonInterface $submitted_at
 * @property int|null $reviewed_by
 * @property CarbonInterface|null $reviewed_at
 * @property CarbonInterface|null $completed_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface|null $deleted_at
 */
#[Fillable([
    'applicant_name',
    'applicant_phone',
    'applicant_address',
    'purpose_notes',
    'form_payload',
])]
class ServiceSubmission extends Model
{
    /** @use HasFactory<ServiceSubmissionFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => ServiceSubmissionStatus::Submitted->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'service_requirements_snapshot' => 'array',
            'service_procedures_snapshot' => 'array',
            'form_payload' => 'array',
            'status' => ServiceSubmissionStatus::class,
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Hasilkan nomor pengajuan unik dengan format `PPG-YYYYMMDD-XXXXXX`.
     */
    public static function generateSubmissionNumber(): string
    {
        $dateSegment = now()->format('Ymd');

        do {
            $randomSegment = Str::upper(Str::random(6));
            $candidate = "PPG-{$dateSegment}-{$randomSegment}";
        } while (self::withTrashed()->where('submission_number', $candidate)->exists());

        return $candidate;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<VillageService, $this>
     */
    public function villageService(): BelongsTo
    {
        return $this->belongsTo(VillageService::class, 'village_service_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return HasMany<ServiceSubmissionDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(ServiceSubmissionDocument::class, 'service_submission_id')
            ->orderBy('id');
    }

    /**
     * @return HasMany<ServiceSubmissionHistory, $this>
     */
    public function histories(): HasMany
    {
        return $this->hasMany(ServiceSubmissionHistory::class, 'service_submission_id')
            ->orderBy('created_at')
            ->orderBy('id');
    }
}
