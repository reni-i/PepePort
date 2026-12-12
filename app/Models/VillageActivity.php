<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\VillageActivityFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string $category
 * @property string $summary
 * @property string $description
 * @property Carbon|null $activity_date
 * @property string|null $date_label
 * @property string|null $start_time
 * @property string|null $end_time
 * @property string|null $time_label
 * @property string $location
 * @property string $organizer
 * @property string|null $source_name
 * @property string|null $source_url
 * @property string|null $image_path
 * @property string|null $image_attribution
 * @property string|null $image_source_url
 * @property string $publication_status
 * @property bool $is_featured
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
class VillageActivity extends Model
{
    /** @use HasFactory<VillageActivityFactory> */
    use HasFactory, SoftDeletes;

    public const PUBLICATION_DRAFT = 'draft';

    public const PUBLICATION_PUBLISHED = 'published';

    /**
     * @var list<string>
     */
    public const PUBLICATION_STATUSES = [
        self::PUBLICATION_DRAFT,
        self::PUBLICATION_PUBLISHED,
    ];

    public const TIME_STATUS_UPCOMING = 'akan_datang';

    public const TIME_STATUS_COMPLETED = 'selesai';

    /**
     * @var list<string>
     */
    public const CATEGORIES = [
        'Sosial',
        'Musyawarah',
        'Pemberdayaan',
        'Kesehatan',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'slug',
        'category',
        'summary',
        'description',
        'activity_date',
        'date_label',
        'start_time',
        'end_time',
        'time_label',
        'location',
        'organizer',
        'source_name',
        'source_url',
        'image_path',
        'image_attribution',
        'image_source_url',
        'publication_status',
        'is_featured',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activity_date' => 'date:Y-m-d',
            'is_featured' => 'boolean',
        ];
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

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('publication_status', self::PUBLICATION_PUBLISHED);
    }

    public function isPublished(): bool
    {
        return $this->publication_status === self::PUBLICATION_PUBLISHED;
    }

    public function resolveTimeStatus(?CarbonInterface $referenceNow = null): string
    {
        $now = $referenceNow ?? now();
        $date = $this->activity_date;

        if ($date === null) {
            return self::TIME_STATUS_COMPLETED;
        }

        $today = $now->copy()->startOfDay();
        $activityDay = $date->copy()->startOfDay();

        if ($activityDay->lt($today)) {
            return self::TIME_STATUS_COMPLETED;
        }

        if ($activityDay->gt($today)) {
            return self::TIME_STATUS_UPCOMING;
        }

        if (is_string($this->end_time) && preg_match('/^\d{2}:\d{2}$/', $this->end_time) === 1) {
            $endMoment = $date->copy()->setTimeFromTimeString($this->end_time.':00');

            if ($now->gt($endMoment)) {
                return self::TIME_STATUS_COMPLETED;
            }
        }

        return self::TIME_STATUS_UPCOMING;
    }

    public function resolvedTimeLabel(): string
    {
        if (is_string($this->time_label) && trim($this->time_label) !== '') {
            return trim($this->time_label);
        }

        $hasStart = is_string($this->start_time) && trim($this->start_time) !== '';
        $hasEnd = is_string($this->end_time) && trim($this->end_time) !== '';

        if ($hasStart && $hasEnd) {
            return "{$this->formatTimeDot((string) $this->start_time)} – {$this->formatTimeDot((string) $this->end_time)} WIB";
        }

        if ($hasStart) {
            return "{$this->formatTimeDot((string) $this->start_time)} WIB – Selesai";
        }

        return 'Menunggu konfirmasi waktu';
    }

    private function formatTimeDot(string $time): string
    {
        return str_replace(':', '.', trim($time));
    }
}
