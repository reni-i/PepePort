<?php

namespace App\Models;

use App\Observers\PublicVillageServiceObserver;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $village_service_id
 * @property string $title
 * @property string $slug
 * @property string|null $summary
 * @property string|null $action_note
 * @property list<array{label: string, requirement_type: string, condition_note: string|null}> $requirements
 * @property list<string>|null $procedures
 * @property list<string>|null $special_notes
 * @property int $sort_order
 * @property bool $is_active
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[ObservedBy([PublicVillageServiceObserver::class])]
#[Fillable([
    'village_service_id',
    'title',
    'slug',
    'summary',
    'action_note',
    'requirements',
    'procedures',
    'special_notes',
    'sort_order',
    'is_active',
])]
class VillageServiceSubService extends Model
{
    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sort_order' => 0,
        'is_active' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requirements' => 'array',
            'procedures' => 'array',
            'special_notes' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<VillageService, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(VillageService::class, 'village_service_id');
    }
}
