<?php

namespace App\Models;

use App\Observers\VillageKnowledgeObserver;
use Carbon\CarbonInterface;
use Database\Factories\VillageKnowledgeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string $category
 * @property string|null $reference_url
 * @property list<string> $keywords
 * @property string $summary
 * @property string|null $content
 * @property bool $is_verified
 * @property bool $is_active
 * @property string $source_type
 * @property int|null $source_id
 * @property int|null $verified_by
 * @property CarbonInterface|null $verified_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface|null $deleted_at
 */
#[ObservedBy([VillageKnowledgeObserver::class])]
#[Fillable([
    'slug',
    'title',
    'category',
    'reference_url',
    'keywords',
    'summary',
    'content',
    'is_active',
])]
class VillageKnowledge extends Model
{
    /** @use HasFactory<VillageKnowledgeFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'village_knowledges';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_verified' => false,
        'is_active' => true,
        'source_type' => 'manual',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'keywords' => 'array',
            'is_verified' => 'boolean',
            'is_active' => 'boolean',
            'source_id' => 'integer',
            'verified_at' => 'datetime',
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
