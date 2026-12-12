<?php

namespace Database\Factories;

use App\Enums\SubmissionDocumentStatus;
use App\Models\ServiceSubmission;
use App\Models\ServiceSubmissionDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ServiceSubmissionDocument>
 */
class ServiceSubmissionDocumentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $uuid = Str::uuid()->toString();

        return [
            'service_submission_id' => ServiceSubmission::factory(),
            'document_label' => 'Dokumen Persyaratan Contoh',
            'requirement_key' => 'req-1',
            'disk' => 'local',
            'file_path' => "submissions/1/{$uuid}.pdf",
            'original_name' => 'dokumen-contoh.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 102400,
            'verification_status' => SubmissionDocumentStatus::Pending,
            'revision_note' => null,
            'verified_by' => null,
            'verified_at' => null,
        ];
    }

    public function accepted(?User $verifier = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'verification_status' => SubmissionDocumentStatus::Accepted,
            'verified_by' => $verifier?->id,
            'verified_at' => now(),
        ]);
    }

    public function revisionNeeded(string $note = 'Mohon unggah ulang berkas contoh yang lebih jelas.', ?User $verifier = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'verification_status' => SubmissionDocumentStatus::RevisionNeeded,
            'revision_note' => $note,
            'verified_by' => $verifier?->id,
            'verified_at' => now(),
        ]);
    }
}
