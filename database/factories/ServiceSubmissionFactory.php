<?php

namespace Database\Factories;

use App\Enums\ServiceSubmissionStatus;
use App\Models\ServiceSubmission;
use App\Models\User;
use App\Models\VillageService;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ServiceSubmission>
 */
class ServiceSubmissionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = $this->faker->unique()->numberBetween(1, 99999);
        $randomCode = Str::upper(Str::random(6));

        return [
            'submission_number' => 'PPG-'.now()->format('Ymd').'-'.$randomCode,
            'user_id' => User::factory()->warga(),
            'village_service_id' => VillageService::factory(),
            'service_title_snapshot' => "Layanan Contoh Pengajuan {$number}",
            'service_slug_snapshot' => "layanan-contoh-pengajuan-{$number}",
            'service_category_snapshot' => VillageService::CATEGORY_CERTIFICATE,
            'service_requirements_snapshot' => [
                'Contoh dokumen identitas pemohon',
                'Contoh pengantar RT/RW setempat',
            ],
            'service_procedures_snapshot' => [
                'Contoh langkah 1: Unggah dokumen persyaratan',
                'Contoh langkah 2: Pemeriksaan oleh petugas desa',
            ],
            'applicant_name' => 'Pemohon Contoh '.$number,
            'applicant_phone' => '08120000'.str_pad((string) ($number % 10000), 4, '0', STR_PAD_LEFT),
            'applicant_address' => 'Dusun Contoh RT 01 RW 01, Wilayah Uji',
            'purpose_notes' => 'Keperluan contoh administrasi pengujian sistem.',
            'form_payload' => [
                'checked_requirements' => ['Contoh dokumen identitas pemohon'],
                'notes' => 'Catatan pengajuan contoh.',
            ],
            'status' => ServiceSubmissionStatus::Submitted,
            'admin_notes' => null,
            'submitted_at' => now(),
            'reviewed_by' => null,
            'reviewed_at' => null,
            'completed_at' => null,
        ];
    }

    public function withStatus(ServiceSubmissionStatus $status, ?User $reviewer = null, ?string $adminNotes = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => $status,
            'admin_notes' => $adminNotes,
            'reviewed_by' => $reviewer?->id,
            'reviewed_at' => $reviewer !== null ? now() : null,
            'completed_at' => $status === ServiceSubmissionStatus::Completed ? now() : null,
        ]);
    }
}
