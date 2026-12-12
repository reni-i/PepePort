<?php

namespace App\Models;

use App\Enums\ServiceSubmissionStatus;
use Carbon\CarbonInterface;
use Database\Factories\ServiceSubmissionHistoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Kontrak: kolom `note` ikut ditampilkan pada riwayat pengajuan warga sehingga
 * workflow review admin mendatang hanya boleh mengisi pesan yang layak dilihat warga
 * (catatan internal petugas tetap disimpan pada `service_submissions.admin_notes`).
 *
 * @property int $id
 * @property int $service_submission_id
 * @property ServiceSubmissionStatus|null $from_status
 * @property ServiceSubmissionStatus $to_status
 * @property int|null $actor_id
 * @property string $actor_role
 * @property string|null $note
 * @property CarbonInterface $created_at
 */
#[Fillable([])]
class ServiceSubmissionHistory extends Model
{
    /** @use HasFactory<ServiceSubmissionHistoryFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_status' => ServiceSubmissionStatus::class,
            'to_status' => ServiceSubmissionStatus::class,
            'created_at' => 'datetime',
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
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
