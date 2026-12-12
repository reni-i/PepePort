<?php

namespace Tests\Feature;

use App\Enums\ServiceSubmissionStatus;
use App\Enums\SubmissionDocumentStatus;
use App\Enums\UserRole;
use App\Models\ServiceSubmission;
use App\Models\ServiceSubmissionDocument;
use App\Models\ServiceSubmissionHistory;
use App\Models\User;
use App\Models\VillageService;
use App\Services\Media\PrivateSubmissionDocumentStorage;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class ServiceSubmissionModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrations_create_expected_tables_columns_indexes_and_unique_submission_number(): void
    {
        $this->assertTrue(Schema::hasTable('service_submissions'));
        $this->assertTrue(Schema::hasTable('service_submission_documents'));
        $this->assertTrue(Schema::hasTable('service_submission_histories'));

        $this->assertTrue(Schema::hasColumns('service_submissions', [
            'id',
            'submission_number',
            'user_id',
            'village_service_id',
            'service_title_snapshot',
            'service_slug_snapshot',
            'service_category_snapshot',
            'service_requirements_snapshot',
            'service_procedures_snapshot',
            'applicant_name',
            'applicant_phone',
            'applicant_address',
            'purpose_notes',
            'form_payload',
            'status',
            'admin_notes',
            'submitted_at',
            'reviewed_by',
            'reviewed_at',
            'completed_at',
            'created_at',
            'updated_at',
            'deleted_at',
        ]));

        $this->assertTrue(Schema::hasColumns('service_submission_documents', [
            'id',
            'service_submission_id',
            'document_label',
            'requirement_key',
            'disk',
            'file_path',
            'original_name',
            'mime_type',
            'file_size',
            'verification_status',
            'revision_note',
            'verified_by',
            'verified_at',
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('service_submission_histories', [
            'id',
            'service_submission_id',
            'from_status',
            'to_status',
            'actor_id',
            'actor_role',
            'note',
            'created_at',
        ]));
        $this->assertFalse(Schema::hasColumn('service_submission_histories', 'updated_at'));

        $this->assertTrue(Schema::hasIndex('service_submissions', 'service_submissions_user_status_created_idx'));
        $this->assertTrue(Schema::hasIndex('service_submissions', 'service_submissions_status_submitted_idx'));
        $this->assertTrue(Schema::hasIndex('service_submissions', 'service_submissions_service_status_idx'));
        $this->assertTrue(Schema::hasIndex('service_submission_documents', 'service_submission_docs_sub_status_idx'));
        $this->assertTrue(Schema::hasIndex('service_submission_histories', 'service_submission_histories_sub_created_idx'));

        $generatedNumber = ServiceSubmission::generateSubmissionNumber();
        $this->assertMatchesRegularExpression('/^PPG-\d{8}-[A-Z0-9]{6}$/', $generatedNumber);

        ServiceSubmission::factory()->create([
            'submission_number' => 'PPG-20261203-ABC123',
        ]);

        $this->expectException(QueryException::class);

        ServiceSubmission::factory()->create([
            'submission_number' => 'PPG-20261203-ABC123',
        ]);
    }

    public function test_models_support_casts_relations_soft_delete_and_null_on_delete(): void
    {
        $warga = User::factory()->warga()->create();
        $adminReviewer = User::factory()->admin()->create();
        $adminDocVerifier = User::factory()->admin()->create();
        $service = VillageService::factory()->verified($adminReviewer)->create();

        $submission = ServiceSubmission::factory()
            ->withStatus(ServiceSubmissionStatus::UnderReview, $adminReviewer, 'Sedang diperiksa.')
            ->create([
                'user_id' => $warga->id,
                'village_service_id' => $service->id,
            ]);

        $document = ServiceSubmissionDocument::factory()
            ->accepted($adminDocVerifier)
            ->create([
                'service_submission_id' => $submission->id,
            ]);

        $history = ServiceSubmissionHistory::factory()->create([
            'service_submission_id' => $submission->id,
            'from_status' => ServiceSubmissionStatus::Submitted,
            'to_status' => ServiceSubmissionStatus::UnderReview,
            'actor_id' => $adminReviewer->id,
            'actor_role' => UserRole::Admin->value,
        ]);

        $fresh = $submission->fresh();
        $this->assertNotNull($fresh);
        $this->assertSame(ServiceSubmissionStatus::UnderReview, $fresh->status);
        $this->assertIsArray($fresh->service_requirements_snapshot);
        $this->assertIsArray($fresh->service_procedures_snapshot);
        $this->assertIsArray($fresh->form_payload);
        $this->assertInstanceOf(CarbonInterface::class, $fresh->submitted_at);
        $this->assertInstanceOf(CarbonInterface::class, $fresh->reviewed_at);
        $this->assertSame($warga->id, $fresh->applicant?->id);
        $this->assertSame($service->id, $fresh->villageService?->id);
        $this->assertSame($adminReviewer->id, $fresh->reviewer?->id);
        $this->assertCount(1, $fresh->documents);
        $this->assertCount(1, $fresh->histories);

        $freshDocument = $document->fresh();
        $this->assertNotNull($freshDocument);
        $this->assertSame(SubmissionDocumentStatus::Accepted, $freshDocument->verification_status);
        $this->assertSame($submission->id, $freshDocument->submission?->id);
        $this->assertSame($adminDocVerifier->id, $freshDocument->verifier?->id);

        $freshHistory = $history->fresh();
        $this->assertNotNull($freshHistory);
        $this->assertSame(ServiceSubmissionStatus::Submitted, $freshHistory->from_status);
        $this->assertSame(ServiceSubmissionStatus::UnderReview, $freshHistory->to_status);
        $this->assertSame($submission->id, $freshHistory->submission?->id);
        $this->assertSame($adminReviewer->id, $freshHistory->actor?->id);

        // Soft delete pengajuan tetap mempertahankan snapshot, dokumen, dan riwayat.
        $fresh->delete();
        $this->assertSoftDeleted('service_submissions', ['id' => $fresh->id]);
        $this->assertDatabaseHas('service_submission_documents', ['id' => $document->id]);
        $this->assertDatabaseHas('service_submission_histories', ['id' => $history->id]);

        // Penghapusan akun warga, reviewer, verifier, maupun layanan memakai nullOnDelete sehingga arsip tetap utuh.
        $warga->delete();
        $adminReviewer->delete();
        $adminDocVerifier->delete();
        $service->forceDelete();

        $archivedSubmission = ServiceSubmission::withTrashed()->findOrFail($fresh->id);
        $this->assertNull($archivedSubmission->user_id);
        $this->assertNull($archivedSubmission->village_service_id);
        $this->assertNull($archivedSubmission->reviewed_by);
        $this->assertNotEmpty($archivedSubmission->service_title_snapshot);

        $archivedDocument = $document->fresh();
        $this->assertNotNull($archivedDocument);
        $this->assertNull($archivedDocument->verified_by);

        $archivedHistory = $history->fresh();
        $this->assertNotNull($archivedHistory);
        $this->assertNull($archivedHistory->actor_id);
    }

    public function test_models_block_mass_assignment_on_protected_fields(): void
    {
        $warga = User::factory()->warga()->create();
        $admin = User::factory()->admin()->create();
        $service = VillageService::factory()->create();

        $submission = new ServiceSubmission([
            'submission_number' => 'PPG-PALSU-000001',
            'user_id' => $warga->id,
            'village_service_id' => $service->id,
            'service_title_snapshot' => 'Snapshot Palsu',
            'service_slug_snapshot' => 'snapshot-palsu',
            'service_category_snapshot' => 'Kategori Palsu',
            'service_requirements_snapshot' => ['Palsu'],
            'service_procedures_snapshot' => ['Palsu'],
            'applicant_name' => 'Pemohon Resmi Uji',
            'applicant_phone' => '08123456789',
            'applicant_address' => 'Alamat Uji',
            'purpose_notes' => 'Keperluan Uji',
            'form_payload' => ['catatan' => 'isi'],
            'status' => ServiceSubmissionStatus::Approved->value,
            'admin_notes' => 'Disetujui sendiri',
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
            'completed_at' => now(),
        ]);

        $this->assertNull($submission->getAttribute('submission_number'));
        $this->assertNull($submission->getAttribute('user_id'));
        $this->assertNull($submission->getAttribute('village_service_id'));
        $this->assertNull($submission->getAttribute('service_title_snapshot'));
        $this->assertNull($submission->getAttribute('admin_notes'));
        $this->assertNull($submission->getAttribute('reviewed_by'));
        $this->assertNull($submission->getAttribute('reviewed_at'));
        $this->assertNull($submission->getAttribute('completed_at'));
        $this->assertSame(ServiceSubmissionStatus::Submitted, $submission->status);

        $doc = new ServiceSubmissionDocument([
            'service_submission_id' => 999,
            'document_label' => 'KTP Pemohon',
            'requirement_key' => 'req-ktp',
            'disk' => 'public',
            'file_path' => 'public/hack.jpg',
            'original_name' => 'hack.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 123,
            'verification_status' => SubmissionDocumentStatus::Accepted->value,
            'revision_note' => 'Bypass',
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ]);

        $this->assertNull($doc->getAttribute('service_submission_id'));
        $this->assertNull($doc->getAttribute('file_path'));
        $this->assertSame('local', $doc->disk);
        $this->assertSame(SubmissionDocumentStatus::Pending, $doc->verification_status);
        $this->assertNull($doc->getAttribute('verified_by'));

        try {
            new ServiceSubmissionHistory([
                'service_submission_id' => 999,
                'from_status' => ServiceSubmissionStatus::Submitted->value,
                'to_status' => ServiceSubmissionStatus::Completed->value,
                'actor_id' => $admin->id,
                'actor_role' => 'admin',
                'note' => 'Bypass',
            ]);
            $this->fail('Expected MassAssignmentException for ServiceSubmissionHistory.');
        } catch (MassAssignmentException) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_submission_status_enum_enforces_approved_transition_rules_and_terminal_states(): void
    {
        // Transisi yang sah
        $this->assertTrue(ServiceSubmissionStatus::Submitted->canTransitionTo(ServiceSubmissionStatus::UnderReview));
        $this->assertTrue(ServiceSubmissionStatus::UnderReview->canTransitionTo(ServiceSubmissionStatus::RevisionRequested));
        $this->assertTrue(ServiceSubmissionStatus::UnderReview->canTransitionTo(ServiceSubmissionStatus::Approved));
        $this->assertTrue(ServiceSubmissionStatus::UnderReview->canTransitionTo(ServiceSubmissionStatus::Rejected));
        $this->assertTrue(ServiceSubmissionStatus::RevisionRequested->canTransitionTo(ServiceSubmissionStatus::Resubmitted));
        $this->assertTrue(ServiceSubmissionStatus::Resubmitted->canTransitionTo(ServiceSubmissionStatus::UnderReview));
        $this->assertTrue(ServiceSubmissionStatus::Approved->canTransitionTo(ServiceSubmissionStatus::Completed));

        // Transisi tidak sah
        $this->assertFalse(ServiceSubmissionStatus::Submitted->canTransitionTo(ServiceSubmissionStatus::Approved));
        $this->assertFalse(ServiceSubmissionStatus::Submitted->canTransitionTo(ServiceSubmissionStatus::Rejected));
        $this->assertFalse(ServiceSubmissionStatus::Submitted->canTransitionTo(ServiceSubmissionStatus::Completed));
        $this->assertFalse(ServiceSubmissionStatus::UnderReview->canTransitionTo(ServiceSubmissionStatus::Submitted));
        $this->assertFalse(ServiceSubmissionStatus::RevisionRequested->canTransitionTo(ServiceSubmissionStatus::Approved));
        $this->assertFalse(ServiceSubmissionStatus::Resubmitted->canTransitionTo(ServiceSubmissionStatus::Approved));
        $this->assertFalse(ServiceSubmissionStatus::Approved->canTransitionTo(ServiceSubmissionStatus::Rejected));

        // Status akhir tidak dapat dilanjutkan ke status apa pun
        $this->assertTrue(ServiceSubmissionStatus::Rejected->isTerminal());
        $this->assertTrue(ServiceSubmissionStatus::Completed->isTerminal());
        $this->assertFalse(ServiceSubmissionStatus::Submitted->isTerminal());

        foreach (ServiceSubmissionStatus::cases() as $target) {
            $this->assertFalse(ServiceSubmissionStatus::Rejected->canTransitionTo($target));
            $this->assertFalse(ServiceSubmissionStatus::Completed->canTransitionTo($target));
        }

        // Dokumen hanya menggunakan status yang diperbolehkan
        $this->assertSame(
            ['pending', 'accepted', 'revision_needed'],
            SubmissionDocumentStatus::values(),
        );
    }

    public function test_policy_separates_warga_ownership_and_admin_review_permissions(): void
    {
        $wargaOwner = User::factory()->warga()->create();
        $otherWarga = User::factory()->warga()->create();
        $admin = User::factory()->admin()->create();

        $submittedByOwner = ServiceSubmission::factory()->create([
            'user_id' => $wargaOwner->id,
            'status' => ServiceSubmissionStatus::Submitted,
        ]);

        $revisionByOwner = ServiceSubmission::factory()->withStatus(
            ServiceSubmissionStatus::RevisionRequested,
            $admin,
            'Perlu perbaikan berkas.',
        )->create([
            'user_id' => $wargaOwner->id,
        ]);

        $ownerDoc = ServiceSubmissionDocument::factory()->create([
            'service_submission_id' => $submittedByOwner->id,
        ]);

        $otherDoc = ServiceSubmissionDocument::factory()->create([
            'service_submission_id' => $revisionByOwner->id,
        ]);

        // Hak warga pemilik
        $this->assertTrue(Gate::forUser($wargaOwner)->allows('viewAny', ServiceSubmission::class));
        $this->assertTrue(Gate::forUser($wargaOwner)->allows('create', ServiceSubmission::class));
        $this->assertTrue(Gate::forUser($wargaOwner)->allows('view', $submittedByOwner));
        $this->assertTrue(Gate::forUser($wargaOwner)->allows('viewDocument', [$submittedByOwner, $ownerDoc]));
        $this->assertFalse(Gate::forUser($wargaOwner)->allows('resubmit', $submittedByOwner));
        $this->assertTrue(Gate::forUser($wargaOwner)->allows('resubmit', $revisionByOwner));
        $this->assertFalse(Gate::forUser($wargaOwner)->allows('review', $submittedByOwner));
        $this->assertFalse(Gate::forUser($wargaOwner)->allows('delete', $submittedByOwner));
        $this->assertFalse(Gate::forUser($wargaOwner)->allows('forceDelete', $submittedByOwner));

        // Dokumen yang bukan milik pengajuan tersebut ditolak
        $this->assertFalse(Gate::forUser($wargaOwner)->allows('viewDocument', [$submittedByOwner, $otherDoc]));

        // Warga lain ditolak sepenuhnya atas pengajuan orang lain
        $this->assertFalse(Gate::forUser($otherWarga)->allows('view', $submittedByOwner));
        $this->assertFalse(Gate::forUser($otherWarga)->allows('resubmit', $revisionByOwner));
        $this->assertFalse(Gate::forUser($otherWarga)->allows('viewDocument', [$submittedByOwner, $ownerDoc]));

        // Admin dapat memeriksa & mengelola, tetapi tidak boleh create melalui alur warga
        $this->assertTrue(Gate::forUser($admin)->allows('viewAny', ServiceSubmission::class));
        $this->assertFalse(Gate::forUser($admin)->allows('create', ServiceSubmission::class));
        $this->assertTrue(Gate::forUser($admin)->allows('view', $submittedByOwner));
        $this->assertTrue(Gate::forUser($admin)->allows('review', $submittedByOwner));
        $this->assertTrue(Gate::forUser($admin)->allows('viewDocument', [$submittedByOwner, $ownerDoc]));
        $this->assertFalse(Gate::forUser($admin)->allows('viewDocument', [$submittedByOwner, $otherDoc]));
        $this->assertTrue(Gate::forUser($admin)->allows('delete', $submittedByOwner));
        $this->assertTrue(Gate::forUser($admin)->allows('restore', $submittedByOwner));
        $this->assertFalse(Gate::forUser($admin)->allows('forceDelete', $submittedByOwner));
    }

    public function test_private_submission_document_storage_stores_safely_in_local_disk_and_rejects_disallowed_files(): void
    {
        Storage::fake(PrivateSubmissionDocumentStorage::DISK);
        Storage::fake('public');

        $storage = app(PrivateSubmissionDocumentStorage::class);

        $pdf = UploadedFile::fake()->create('ktp-pribadi.pdf', 512, 'application/pdf');
        $storedPdf = $storage->storeForSubmission($pdf, 42);

        $this->assertSame('local', $storedPdf['disk']);
        $this->assertStringStartsWith('submissions/42/', $storedPdf['file_path']);
        $this->assertStringEndsWith('.pdf', $storedPdf['file_path']);
        $this->assertStringNotContainsString('ktp-pribadi', $storedPdf['file_path']);
        $this->assertSame('ktp-pribadi.pdf', $storedPdf['original_name']);
        $this->assertSame('application/pdf', $storedPdf['mime_type']);

        Storage::disk('local')->assertExists($storedPdf['file_path']);
        Storage::disk('public')->assertMissing($storedPdf['file_path']);
        $this->assertTrue($storage->exists($storedPdf['file_path']));
        $this->assertStringContainsString('submissions', $storage->path($storedPdf['file_path']));

        $image = UploadedFile::fake()->image('surat-pengantar.png', 400, 300);
        $storedImg = $storage->storeForSubmission($image, 42);
        $this->assertStringEndsWith('.png', $storedImg['file_path']);
        Storage::disk('local')->assertExists($storedImg['file_path']);

        $this->assertTrue($storage->delete($storedPdf['file_path']));
        Storage::disk('local')->assertMissing($storedPdf['file_path']);

        // Tolak SVG
        $svgFile = UploadedFile::fake()->create('malware.svg', 10, 'image/svg+xml');

        try {
            $storage->storeForSubmission($svgFile, 42);
            $this->fail('Expected InvalidArgumentException for SVG upload.');
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }

        // Tolak HTML / JS / PHP
        $htmlFile = UploadedFile::fake()->create('page.html', 10, 'text/html');

        try {
            $storage->storeForSubmission($htmlFile, 42);
            $this->fail('Expected InvalidArgumentException for HTML upload.');
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }

        // Tolak file melebihi batas 5 MB
        $oversizedPdf = UploadedFile::fake()->create('terlalu-besar.pdf', 6000, 'application/pdf');

        try {
            $storage->storeForSubmission($oversizedPdf, 42);
            $this->fail('Expected InvalidArgumentException for oversized PDF upload.');
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }
    }
}
