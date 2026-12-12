<?php

namespace Database\Factories;

use App\Enums\ServiceSubmissionStatus;
use App\Enums\UserRole;
use App\Models\ServiceSubmission;
use App\Models\ServiceSubmissionHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceSubmissionHistory>
 */
class ServiceSubmissionHistoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'service_submission_id' => ServiceSubmission::factory(),
            'from_status' => null,
            'to_status' => ServiceSubmissionStatus::Submitted,
            'actor_id' => User::factory()->warga(),
            'actor_role' => UserRole::Warga->value,
            'note' => 'Pengajuan contoh dikirim oleh pemohon.',
            'created_at' => now(),
        ];
    }
}
