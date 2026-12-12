<?php

namespace App\Models;

use App\Enums\SubmissionDocumentStatus;
use Carbon\CarbonInterface;
use Database\Factories\ServiceSubmissionDocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Kontrak: kolom `revision_note` digunakan khusus untuk instruksi perbaikan berkas
 * yang ditujukan kepada warga dan tidak boleh diisi catatan internal admin.
 *
 * @property int $id
 * @property int $service_submission_id
 * @property string $document_label
 * @property string|null $requirement_key
 * @property string $disk
 * @property string $file_path
 * @property string $original_name
 * @property string $mime_type
 * @property int $file_size
 * @property SubmissionDocumentStatus $verification_status
 * @property string|null $revision_note
 * @property int|null $verified_by
 * @property CarbonInterface|null $verified_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[Fillable([
    'document_label',
    'requirement_key',
])]
class ServiceSubmissionDocument extends Model
{
    /** @use HasFactory<ServiceSubmissionDocumentFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'disk' => 'local',
        'verification_status' => SubmissionDocumentStatus::Pending->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'verification_status' => SubmissionDocumentStatus::class,
            'verified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ServiceSubmission, $this>
     */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(ServiceSubmission::class, 'service_submission_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
