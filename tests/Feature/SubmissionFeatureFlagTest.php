<?php

namespace Tests\Feature;

use App\Enums\ServiceSubmissionStatus;
use App\Enums\SubmissionDocumentStatus;
use App\Models\ServiceSubmission;
use App\Models\ServiceSubmissionDocument;
use App\Models\User;
use App\Models\VillageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SubmissionFeatureFlagTest extends TestCase
{
    use RefreshDatabase;

    public function test_submissions_feature_flag_defaults_to_false_and_is_shared_to_inertia(): void
    {
        $this->assertFalse(config('portal.submissions_enabled'));

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('portal.submissions_enabled', false),
            );

        config(['portal.submissions_enabled' => true]);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('portal.submissions_enabled', true),
            );
    }

    public function test_resident_submission_routes_return_not_found_and_make_no_changes_when_disabled(): void
    {
        $admin = User::factory()->admin()->create();
        $warga = User::factory()->warga()->create();
        $service = VillageService::factory()->verified($admin)->create([
            'slug' => 'surat-keterangan-domisili',
            'is_active' => true,
        ]);
        $submission = ServiceSubmission::factory()->create([
            'user_id' => $warga->id,
            'village_service_id' => $service->id,
        ]);
        $document = ServiceSubmissionDocument::factory()->create([
            'service_submission_id' => $submission->id,
        ]);

        $initialStatus = $submission->status->value;
        $initialCount = ServiceSubmission::query()->count();

        // Guest mendapat 404 pada endpoint pengajuan yang dinonaktifkan
        $this->get(route('resident.submissions.index'))->assertNotFound();
        $this->get(route('resident.submissions.create', $service->slug))->assertNotFound();
        $this->post(route('resident.submissions.store'), [])->assertNotFound();

        // Warga terautentikasi tetap ditolak dengan 404 dan tidak memicu penyimpanan/mutasi DB
        $this->actingAs($warga)->get(route('resident.submissions.index'))->assertNotFound();
        $this->actingAs($warga)->get(route('resident.submissions.create', $service->slug))->assertNotFound();
        $this->actingAs($warga)->post(route('resident.submissions.store'), [
            'village_service_id' => $service->id,
            'applicant_name' => 'Warga Uji',
            'applicant_phone' => '081234567890',
            'applicant_address' => 'Desa Pepe',
            'documents' => [UploadedFile::fake()->create('ktp.pdf', 100, 'application/pdf')],
        ])->assertNotFound();
        $this->actingAs($warga)->get(route('resident.submissions.show', $submission))->assertNotFound();
        $this->actingAs($warga)->post(route('resident.submissions.resubmit', $submission), [])->assertNotFound();
        $this->actingAs($warga)->get(route('resident.submissions.documents.download', [$submission, $document]))->assertNotFound();

        $this->assertSame($initialCount, ServiceSubmission::query()->count());
        $this->assertSame($initialStatus, $submission->fresh()?->status->value);
    }

    public function test_admin_submission_routes_return_not_found_and_make_no_changes_when_disabled(): void
    {
        $admin = User::factory()->admin()->create();
        $warga = User::factory()->warga()->create();
        $submission = ServiceSubmission::factory()->create([
            'user_id' => $warga->id,
            'admin_notes' => 'Catatan awal',
        ]);
        $document = ServiceSubmissionDocument::factory()->create([
            'service_submission_id' => $submission->id,
        ]);

        // Guest maupun Admin mendapat 404 pada seluruh endpoint review pengajuan
        $this->get(route('admin.submissions.index'))->assertNotFound();

        $this->actingAs($admin)->get(route('admin.submissions.index'))->assertNotFound();
        $this->actingAs($admin)->get(route('admin.submissions.show', $submission))->assertNotFound();
        $this->actingAs($admin)->post(route('admin.submissions.start-review', $submission))->assertNotFound();
        $this->actingAs($admin)->patch(route('admin.submissions.verify-document', [$submission, $document]), [
            'verification_status' => SubmissionDocumentStatus::Accepted->value,
        ])->assertNotFound();
        $this->actingAs($admin)->post(route('admin.submissions.decide', $submission), [
            'decision' => ServiceSubmissionStatus::Approved->value,
        ])->assertNotFound();
        $this->actingAs($admin)->patch(route('admin.submissions.update-notes', $submission), [
            'admin_notes' => 'Diubah',
        ])->assertNotFound();
        $this->actingAs($admin)->get(route('admin.submissions.documents.download', [$submission, $document]))->assertNotFound();
        $this->actingAs($admin)->delete(route('admin.submissions.destroy', $submission))->assertNotFound();
        $this->actingAs($admin)->post(route('admin.submissions.restore', $submission))->assertNotFound();

        $fresh = $submission->fresh();
        $this->assertNotNull($fresh);
        $this->assertSame('Catatan awal', $fresh->admin_notes);
        $this->assertNull($fresh->deleted_at);
    }

    public function test_submission_routes_remain_accessible_in_isolated_test_when_flag_is_enabled(): void
    {
        config(['portal.submissions_enabled' => true]);

        $admin = User::factory()->admin()->create();
        $warga = User::factory()->warga()->create();

        $this->actingAs($warga)
            ->get(route('resident.submissions.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('resident/submissions/index')
                ->where('portal.submissions_enabled', true),
            );

        $this->actingAs($admin)
            ->get(route('admin.submissions.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/submissions/index')
                ->where('portal.submissions_enabled', true),
            );
    }

    public function test_auth_dashboard_public_services_and_other_admin_pages_work_when_submissions_disabled(): void
    {
        $admin = User::factory()->admin()->create();
        $warga = User::factory()->warga()->create();
        $service = VillageService::factory()->verified($admin)->create([
            'slug' => 'surat-keterangan-domisili-warga',
            'is_active' => true,
        ]);

        $this->get(route('login'))->assertOk();
        $this->get('/register')->assertNotFound();
        $this->get(route('layanan.index'))->assertOk();
        $this->get(route('layanan.show', $service->slug))->assertOk();

        $this->actingAs($warga)->get(route('dashboard'))->assertOk();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.services.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.portal-settings.edit'))->assertOk();
    }
}
