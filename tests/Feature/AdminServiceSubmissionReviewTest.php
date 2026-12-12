<?php

namespace Tests\Feature;

use App\Enums\ServiceSubmissionStatus;
use App\Enums\SubmissionDocumentStatus;
use App\Enums\UserRole;
use App\Models\ServiceSubmission;
use App\Models\ServiceSubmissionDocument;
use App\Models\User;
use App\Models\VillageService;
use App\Services\Media\PrivateSubmissionDocumentStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminServiceSubmissionReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['portal.submissions_enabled' => true]);
    }

    public function test_authorization_blocks_guests_and_warga_and_allows_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $warga = User::factory()->warga()->create();
        $submission = ServiceSubmission::factory()->create([
            'user_id' => $warga->id,
        ]);
        $document = ServiceSubmissionDocument::factory()->create([
            'service_submission_id' => $submission->id,
        ]);

        // Guest -> redirect login
        $this->get(route('admin.submissions.index'))->assertRedirect(route('login'));
        $this->get(route('admin.submissions.show', $submission))->assertRedirect(route('login'));
        $this->post(route('admin.submissions.start-review', $submission))->assertRedirect(route('login'));
        $this->patch(route('admin.submissions.verify-document', [$submission, $document]), [
            'verification_status' => SubmissionDocumentStatus::Accepted->value,
        ])->assertRedirect(route('login'));
        $this->post(route('admin.submissions.decide', $submission), [
            'decision' => ServiceSubmissionStatus::Approved->value,
        ])->assertRedirect(route('login'));
        $this->patch(route('admin.submissions.update-notes', $submission), [
            'admin_notes' => 'Catatan',
        ])->assertRedirect(route('login'));
        $this->get(route('admin.submissions.documents.download', [$submission, $document]))->assertRedirect(route('login'));
        $this->delete(route('admin.submissions.destroy', $submission))->assertRedirect(route('login'));
        $this->post(route('admin.submissions.restore', $submission))->assertRedirect(route('login'));

        // Warga -> 403 pada seluruh endpoint admin
        $this->actingAs($warga)->get(route('admin.submissions.index'))->assertForbidden();
        $this->actingAs($warga)->get(route('admin.submissions.show', $submission))->assertForbidden();
        $this->actingAs($warga)->post(route('admin.submissions.start-review', $submission))->assertForbidden();
        $this->actingAs($warga)->patch(route('admin.submissions.verify-document', [$submission, $document]), [
            'verification_status' => SubmissionDocumentStatus::Accepted->value,
        ])->assertForbidden();
        $this->actingAs($warga)->post(route('admin.submissions.decide', $submission), [
            'decision' => ServiceSubmissionStatus::Approved->value,
        ])->assertForbidden();
        $this->actingAs($warga)->patch(route('admin.submissions.update-notes', $submission), [
            'admin_notes' => 'Catatan',
        ])->assertForbidden();
        $this->actingAs($warga)->get(route('admin.submissions.documents.download', [$submission, $document]))->assertForbidden();
        $this->actingAs($warga)->delete(route('admin.submissions.destroy', $submission))->assertForbidden();
        $this->actingAs($warga)->post(route('admin.submissions.restore', $submission))->assertForbidden();

        // Admin -> 200
        $this->actingAs($admin)
            ->get(route('admin.submissions.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/submissions/index')
                ->has('submissions.data', 1)
                ->missing('submissions.data.0.admin_notes'),
            );

        $this->actingAs($admin)
            ->get(route('admin.submissions.show', $submission))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/submissions/show')
                ->where('submission.id', $submission->id),
            );
    }

    public function test_admin_index_supports_search_status_date_archive_and_out_of_range_pagination(): void
    {
        $admin = User::factory()->admin()->create();

        $match = ServiceSubmission::factory()->create([
            'submission_number' => 'PPG-20261201-CARI01',
            'applicant_name' => 'Budi Santoso',
            'service_title_snapshot' => 'Surat Keterangan Domisili',
            'status' => ServiceSubmissionStatus::UnderReview,
            'submitted_at' => '2026-12-01 10:00:00',
        ]);

        ServiceSubmission::factory()->create([
            'submission_number' => 'PPG-20261202-LAIN02',
            'applicant_name' => 'Siti Aminah',
            'service_title_snapshot' => 'Surat Pengantar SKCK',
            'status' => ServiceSubmissionStatus::Submitted,
            'submitted_at' => '2026-12-02 10:00:00',
        ]);

        $trashed = ServiceSubmission::factory()->create([
            'submission_number' => 'PPG-20261203-ARSIP3',
            'applicant_name' => 'Arsip Warga',
            'submitted_at' => '2026-12-03 10:00:00',
        ]);
        $trashed->delete();

        $this->actingAs($admin)
            ->get(route('admin.submissions.index', [
                'search' => 'Budi',
                'status' => ServiceSubmissionStatus::UnderReview->value,
                'date_from' => '2026-12-01',
                'date_to' => '2026-12-01',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('submissions.data', 1)
                ->where('submissions.data.0.id', $match->id),
            );

        // Filter arsip terhapus hanya menampilkan record trashed
        $this->actingAs($admin)
            ->get(route('admin.submissions.index', ['archive' => 'trashed']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('submissions.data', 1)
                ->where('submissions.data.0.id', $trashed->id),
            );

        // Halaman di luar jangkauan diarahkan kembali ke halaman terakhir yang valid
        $this->actingAs($admin)
            ->get(route('admin.submissions.index', ['page' => 99]))
            ->assertRedirect(route('admin.submissions.index'));
    }

    public function test_admin_workflow_transitions_enforce_allowed_paths_and_block_invalid_or_terminal_changes(): void
    {
        $admin = User::factory()->admin()->create();

        $submission = ServiceSubmission::factory()->create([
            'status' => ServiceSubmissionStatus::Submitted,
        ]);

        // Tolak approved langsung dari submitted
        $this->actingAs($admin)
            ->post(route('admin.submissions.decide', $submission), [
                'decision' => ServiceSubmissionStatus::Approved->value,
            ])
            ->assertSessionHasErrors(['status']);

        // submitted -> under_review
        $this->actingAs($admin)
            ->post(route('admin.submissions.start-review', $submission), [
                'public_note' => 'Berkas mulai diperiksa petugas.',
            ])
            ->assertRedirect(route('admin.submissions.show', $submission));

        $fresh = $submission->fresh();
        $this->assertNotNull($fresh);
        $this->assertSame(ServiceSubmissionStatus::UnderReview, $fresh->status);
        $this->assertSame($admin->id, $fresh->reviewed_by);
        $this->assertNotNull($fresh->reviewed_at);

        // Tidak boleh startReview lagi ketika sudah under_review
        $this->actingAs($admin)
            ->post(route('admin.submissions.start-review', $fresh))
            ->assertSessionHasErrors(['status']);

        // under_review -> approved (tanpa dokumen terlampir)
        $this->actingAs($admin)
            ->post(route('admin.submissions.decide', $fresh), [
                'decision' => ServiceSubmissionStatus::Approved->value,
                'public_note' => 'Pengajuan disetujui dan siap diproses.',
            ])
            ->assertRedirect(route('admin.submissions.show', $fresh));

        $approved = $fresh->fresh();
        $this->assertNotNull($approved);
        $this->assertSame(ServiceSubmissionStatus::Approved, $approved->status);

        // approved -> completed
        $this->actingAs($admin)
            ->post(route('admin.submissions.decide', $approved), [
                'decision' => ServiceSubmissionStatus::Completed->value,
                'public_note' => 'Surat telah selesai dan dapat diambil.',
            ])
            ->assertRedirect(route('admin.submissions.show', $approved));

        $completed = $approved->fresh();
        $this->assertNotNull($completed);
        $this->assertSame(ServiceSubmissionStatus::Completed, $completed->status);
        $this->assertNotNull($completed->completed_at);

        // Status terminal completed tidak dapat diubah kembali
        $this->actingAs($admin)
            ->post(route('admin.submissions.decide', $completed), [
                'decision' => ServiceSubmissionStatus::Rejected->value,
                'public_note' => 'Ditolak terlambat.',
            ])
            ->assertSessionHasErrors(['status']);

        // Uji rejected wajib public_note & status terminal tidak dapat dilanjutkan
        $underReviewForReject = ServiceSubmission::factory()
            ->withStatus(ServiceSubmissionStatus::UnderReview, $admin)
            ->create();

        $this->actingAs($admin)
            ->post(route('admin.submissions.decide', $underReviewForReject), [
                'decision' => ServiceSubmissionStatus::Rejected->value,
                'public_note' => '',
            ])
            ->assertSessionHasErrors(['public_note']);

        $this->actingAs($admin)
            ->post(route('admin.submissions.decide', $underReviewForReject), [
                'decision' => ServiceSubmissionStatus::Rejected->value,
                'public_note' => 'Domisili pemohon tidak tercatat di wilayah Desa Pepe.',
            ])
            ->assertRedirect(route('admin.submissions.show', $underReviewForReject));

        $rejected = $underReviewForReject->fresh();
        $this->assertNotNull($rejected);
        $this->assertSame(ServiceSubmissionStatus::Rejected, $rejected->status);

        $this->actingAs($admin)
            ->post(route('admin.submissions.decide', $rejected), [
                'decision' => ServiceSubmissionStatus::Completed->value,
            ])
            ->assertSessionHasErrors(['status']);
    }

    public function test_document_verification_approval_gates_and_private_admin_download_security(): void
    {
        Storage::fake(PrivateSubmissionDocumentStorage::DISK);

        $admin = User::factory()->admin()->create();
        $warga = User::factory()->warga()->create();
        $storage = app(PrivateSubmissionDocumentStorage::class);

        $submission = ServiceSubmission::factory()
            ->withStatus(ServiceSubmissionStatus::UnderReview, $admin)
            ->create(['user_id' => $warga->id]);

        $otherSubmission = ServiceSubmission::factory()->create(['user_id' => $warga->id]);

        $stored = $storage->storeForSubmission(
            UploadedFile::fake()->create('ktp-pemohon.pdf', 120, 'application/pdf'),
            $submission->id,
        );

        $doc = new ServiceSubmissionDocument(['document_label' => 'KTP Pemohon']);
        $doc->service_submission_id = $submission->id;
        $doc->disk = $stored['disk'];
        $doc->file_path = $stored['file_path'];
        $doc->original_name = $stored['original_name'];
        $doc->mime_type = $stored['mime_type'];
        $doc->file_size = $stored['file_size'];
        $doc->save();

        $otherDoc = ServiceSubmissionDocument::factory()->create([
            'service_submission_id' => $otherSubmission->id,
        ]);

        // Admin dapat mengunduh dokumen privat dengan header keamanan & Inertia show tidak membocorkan disk/file_path
        $download = $this->actingAs($admin)
            ->get(route('admin.submissions.documents.download', [$submission, $doc]))
            ->assertOk();
        $download->assertHeader('X-Content-Type-Options', 'nosniff');
        $cacheControl = (string) $download->headers->get('Cache-Control');
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('no-store', $cacheControl);

        $this->actingAs($admin)
            ->get(route('admin.submissions.show', $submission))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('documents', 1)
                ->missing('documents.0.disk')
                ->missing('documents.0.file_path')
                ->where('documents.0.download_url', route('admin.submissions.documents.download', [$submission, $doc], absolute: false)),
            );

        // Dokumen pengajuan lain ditolak
        $this->actingAs($admin)
            ->get(route('admin.submissions.documents.download', [$submission, $otherDoc]))
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('admin.submissions.verify-document', [$submission, $otherDoc]), [
                'verification_status' => SubmissionDocumentStatus::Accepted->value,
            ])
            ->assertForbidden();

        // Approval ditolak saat dokumen masih `pending`
        $this->actingAs($admin)
            ->post(route('admin.submissions.decide', $submission), [
                'decision' => ServiceSubmissionStatus::Approved->value,
            ])
            ->assertSessionHasErrors(['status']);

        // `revision_needed` wajib memiliki revision_note
        $this->actingAs($admin)
            ->patch(route('admin.submissions.verify-document', [$submission, $doc]), [
                'verification_status' => SubmissionDocumentStatus::RevisionNeeded->value,
                'revision_note' => '',
            ])
            ->assertSessionHasErrors(['revision_note']);

        // Tandai dokumen revision_needed
        $this->actingAs($admin)
            ->patch(route('admin.submissions.verify-document', [$submission, $doc]), [
                'verification_status' => SubmissionDocumentStatus::RevisionNeeded->value,
                'revision_note' => 'Foto KTP terpotong di bagian NIK.',
            ])
            ->assertRedirect(route('admin.submissions.show', $submission));

        // Approval ditolak saat ada dokumen `revision_needed`
        $this->actingAs($admin)
            ->post(route('admin.submissions.decide', $submission), [
                'decision' => ServiceSubmissionStatus::Approved->value,
            ])
            ->assertSessionHasErrors(['status']);

        // Tandai `accepted` -> menghapus `revision_note` & mengisi verified_by / verified_at
        $this->actingAs($admin)
            ->patch(route('admin.submissions.verify-document', [$submission, $doc]), [
                'verification_status' => SubmissionDocumentStatus::Accepted->value,
            ])
            ->assertRedirect(route('admin.submissions.show', $submission));

        $freshDoc = $doc->fresh();
        $this->assertNotNull($freshDoc);
        $this->assertSame(SubmissionDocumentStatus::Accepted, $freshDoc->verification_status);
        $this->assertNull($freshDoc->revision_note);
        $this->assertSame($admin->id, $freshDoc->verified_by);
        $this->assertNotNull($freshDoc->verified_at);

        // Sekarang approval berhasil dan pengajuan selesai tidak lagi mengizinkan verifikasi dokumen
        $this->actingAs($admin)
            ->post(route('admin.submissions.decide', $submission), [
                'decision' => ServiceSubmissionStatus::Approved->value,
            ])
            ->assertRedirect(route('admin.submissions.show', $submission));

        $this->actingAs($admin)
            ->post(route('admin.submissions.decide', $submission), [
                'decision' => ServiceSubmissionStatus::Completed->value,
            ])
            ->assertRedirect(route('admin.submissions.show', $submission));

        $this->actingAs($admin)
            ->patch(route('admin.submissions.verify-document', [$submission, $doc]), [
                'verification_status' => SubmissionDocumentStatus::RevisionNeeded->value,
                'revision_note' => 'Mencoba ubah setelah selesai.',
            ])
            ->assertSessionHasErrors(['status']);
    }

    public function test_internal_notes_isolation_and_audit_field_tampering_protection(): void
    {
        $admin = User::factory()->admin()->create();
        $warga = User::factory()->warga()->create();

        $submission = ServiceSubmission::factory()
            ->withStatus(ServiceSubmissionStatus::UnderReview, $admin)
            ->create([
                'user_id' => $warga->id,
                'admin_notes' => null,
            ]);

        $initialHistoryCount = $submission->histories()->count();

        // Update catatan internal tidak mengubah status dan tidak menulis history
        $secretNote = 'Catatan internal rahasia: pemohon pernah menunggak retribusi desa.';

        $this->actingAs($admin)
            ->patch(route('admin.submissions.update-notes', $submission), [
                'admin_notes' => $secretNote,
            ])
            ->assertRedirect(route('admin.submissions.show', $submission));

        $fresh = $submission->fresh();
        $this->assertNotNull($fresh);
        $this->assertSame($secretNote, $fresh->admin_notes);
        $this->assertSame(ServiceSubmissionStatus::UnderReview, $fresh->status);
        $this->assertSame($initialHistoryCount, $fresh->histories()->count());

        // Halaman admin dapat melihat `admin_notes`
        $this->actingAs($admin)
            ->get(route('admin.submissions.show', $fresh))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('submission.admin_notes', $secretNote),
            );

        // Halaman warga TIDAK pernah menerima `admin_notes` maupun teks sensitif tersebut
        $this->actingAs($warga)
            ->get(route('resident.submissions.show', $fresh))
            ->assertOk()
            ->assertDontSee($secretNote, false)
            ->assertInertia(fn (Assert $page) => $page
                ->missing('submission.admin_notes'),
            );

        // Manipulasi field audit atau status mentah pada request ditolak validasi
        $this->actingAs($admin)
            ->post(route('admin.submissions.decide', $fresh), [
                'decision' => ServiceSubmissionStatus::Approved->value,
                'status' => ServiceSubmissionStatus::Completed->value,
                'reviewed_by' => 99999,
                'applicant_name' => 'Nama Diubah Admin',
            ])
            ->assertSessionHasErrors(['status', 'reviewed_by', 'applicant_name']);
    }

    public function test_end_to_end_revision_cycle_preserves_permanent_history_context_after_resubmit(): void
    {
        Storage::fake(PrivateSubmissionDocumentStorage::DISK);

        $admin = User::factory()->admin()->create();
        $warga = User::factory()->warga()->create();
        $service = VillageService::factory()->verified($admin)->create(['is_active' => true]);

        // 1. Warga mengirim pengajuan baru
        $this->actingAs($warga)
            ->post(route('resident.submissions.store'), [
                'village_service_id' => $service->id,
                'applicant_name' => $warga->name,
                'applicant_phone' => '081234567890',
                'applicant_address' => 'Dusun Pepe RT 01',
                'documents' => [
                    [
                        'document_label' => 'Scan KK',
                        'file' => UploadedFile::fake()->image('kk-buram.jpg', 200, 200),
                    ],
                ],
            ])
            ->assertRedirect();

        $submission = ServiceSubmission::query()->firstOrFail();
        $document = $submission->documents()->firstOrFail();

        // 2. Admin mulai pemeriksaan (submitted -> under_review)
        $this->actingAs($admin)
            ->post(route('admin.submissions.start-review', $submission))
            ->assertRedirect(route('admin.submissions.show', $submission));

        // 3. Admin meminta revisi dokumen (revision_needed) + memutuskan revision_requested
        $docRevisionReason = 'Nomor KK pada pojok kiri tidak terbaca karena buram.';
        $this->actingAs($admin)
            ->patch(route('admin.submissions.verify-document', [$submission, $document]), [
                'verification_status' => SubmissionDocumentStatus::RevisionNeeded->value,
                'revision_note' => $docRevisionReason,
            ])
            ->assertRedirect(route('admin.submissions.show', $submission));

        $secretNote = 'Catatan internal rahasia saat meminta revisi.';
        $this->actingAs($admin)
            ->post(route('admin.submissions.decide', $submission), [
                'decision' => ServiceSubmissionStatus::RevisionRequested->value,
                'public_note' => 'Silakan unggah ulang foto KK yang lebih terang.',
                'internal_notes' => $secretNote,
            ])
            ->assertRedirect(route('admin.submissions.show', $submission));

        $afterRevisionRequest = $submission->fresh();
        $this->assertNotNull($afterRevisionRequest);
        $this->assertSame(ServiceSubmissionStatus::RevisionRequested, $afterRevisionRequest->status);

        // 4. Warga mengganti berkas dan mengirim ulang (revision_requested -> resubmitted)
        $this->actingAs($warga)
            ->post(route('resident.submissions.resubmit', $afterRevisionRequest), [
                'applicant_name' => $warga->name,
                'applicant_phone' => '081234567890',
                'applicant_address' => 'Dusun Pepe RT 01',
                'replace_documents' => [
                    [
                        'document_id' => $document->id,
                        'file' => UploadedFile::fake()->image('kk-jelas.png', 500, 400),
                    ],
                ],
            ])
            ->assertRedirect(route('resident.submissions.show', $afterRevisionRequest));

        // `revision_note` pada dokumen ter-reset menjadi null, namun history lama tetap menyimpan alasan revisi!
        $resetDoc = $document->fresh();
        $this->assertNotNull($resetDoc);
        $this->assertNull($resetDoc->revision_note);
        $this->assertSame(SubmissionDocumentStatus::Pending, $resetDoc->verification_status);

        $revisionHistory = $afterRevisionRequest->histories()
            ->where('to_status', ServiceSubmissionStatus::RevisionRequested->value)
            ->first();
        $this->assertNotNull($revisionHistory);
        $this->assertStringContainsString('Scan KK', (string) $revisionHistory->note);
        $this->assertStringContainsString($docRevisionReason, (string) $revisionHistory->note);
        $this->assertStringNotContainsString($secretNote, (string) $revisionHistory->note);

        // 5. Admin memeriksa ulang (resubmitted -> under_review), menyetujui dokumen & pengajuan
        $this->actingAs($admin)
            ->post(route('admin.submissions.start-review', $afterRevisionRequest))
            ->assertRedirect(route('admin.submissions.show', $afterRevisionRequest));

        $this->actingAs($admin)
            ->patch(route('admin.submissions.verify-document', [$afterRevisionRequest, $resetDoc]), [
                'verification_status' => SubmissionDocumentStatus::Accepted->value,
            ])
            ->assertRedirect(route('admin.submissions.show', $afterRevisionRequest));

        $this->actingAs($admin)
            ->post(route('admin.submissions.decide', $afterRevisionRequest), [
                'decision' => ServiceSubmissionStatus::Approved->value,
                'public_note' => 'Dokumen perbaikan lengkap, pengajuan disetujui.',
            ])
            ->assertRedirect(route('admin.submissions.show', $afterRevisionRequest));

        // Pastikan response warga tetap bebas `admin_notes` setelah seluruh siklus selesai
        $this->actingAs($warga)
            ->get(route('resident.submissions.show', $afterRevisionRequest))
            ->assertOk()
            ->assertDontSee($secretNote, false)
            ->assertInertia(fn (Assert $page) => $page
                ->where('submission.status', ServiceSubmissionStatus::Approved->value)
                ->missing('submission.admin_notes')
                ->has('histories', 6),
            );
    }

    public function test_archive_soft_delete_blocks_review_preserves_private_files_and_restore_resumes_review(): void
    {
        Storage::fake(PrivateSubmissionDocumentStorage::DISK);

        $admin = User::factory()->admin()->create();
        $warga = User::factory()->warga()->create();
        $storage = app(PrivateSubmissionDocumentStorage::class);

        $submission = ServiceSubmission::factory()->create([
            'user_id' => $warga->id,
            'status' => ServiceSubmissionStatus::Submitted,
        ]);

        $stored = $storage->storeForSubmission(
            UploadedFile::fake()->create('arsip.pdf', 80, 'application/pdf'),
            $submission->id,
        );

        $doc = new ServiceSubmissionDocument(['document_label' => 'Lampiran']);
        $doc->service_submission_id = $submission->id;
        $doc->disk = $stored['disk'];
        $doc->file_path = $stored['file_path'];
        $doc->original_name = $stored['original_name'];
        $doc->mime_type = $stored['mime_type'];
        $doc->file_size = $stored['file_size'];
        $doc->save();

        // Soft delete ke arsip
        $this->actingAs($admin)
            ->delete(route('admin.submissions.destroy', $submission))
            ->assertRedirect(route('admin.submissions.index'));

        $this->assertSoftDeleted('service_submissions', ['id' => $submission->id]);
        Storage::disk('local')->assertExists($stored['file_path']);

        // Record yang terhapus ditolak di endpoint detail & review biasa (404)
        $this->actingAs($admin)->get(route('admin.submissions.show', $submission))->assertNotFound();
        $this->actingAs($admin)->post(route('admin.submissions.start-review', $submission))->assertNotFound();
        $this->actingAs($admin)->patch(route('admin.submissions.verify-document', [$submission, $doc]), [
            'verification_status' => SubmissionDocumentStatus::Accepted->value,
        ])->assertNotFound();

        // Restore dari arsip
        $this->actingAs($admin)
            ->post(route('admin.submissions.restore', $submission))
            ->assertRedirect();

        $restored = $submission->fresh();
        $this->assertNotNull($restored);
        $this->assertNull($restored->deleted_at);

        // Setelah dipulihkan, pengajuan dapat kembali diproses sesuai statusnya
        $this->actingAs($admin)
            ->post(route('admin.submissions.start-review', $restored))
            ->assertRedirect(route('admin.submissions.show', $restored));

        $this->assertSame(ServiceSubmissionStatus::UnderReview, $restored->fresh()?->status);
        $this->assertSame(UserRole::Admin->value, $restored->histories()->latest('id')->first()?->actor_role);
    }

    public function test_admin_index_escapes_sql_wildcard_characters_literally_in_search(): void
    {
        $admin = User::factory()->admin()->create();

        $withPercent = ServiceSubmission::factory()->create([
            'submission_number' => 'PPG-20261203-PCT001',
            'applicant_name' => 'Warga 100% Sah',
            'service_title_snapshot' => 'Layanan Biasa',
        ]);

        $withUnderscore = ServiceSubmission::factory()->create([
            'submission_number' => 'PPG-20261203-UND002',
            'applicant_name' => 'Warga_Underscore',
            'service_title_snapshot' => 'Layanan Biasa',
        ]);

        $withBang = ServiceSubmission::factory()->create([
            'submission_number' => 'PPG-20261203-EXC003',
            'applicant_name' => 'Warga!Seru',
            'service_title_snapshot' => 'Layanan Biasa',
        ]);

        ServiceSubmission::factory()->create([
            'submission_number' => 'PPG-20261203-NOR004',
            'applicant_name' => 'Warga Biasa',
            'service_title_snapshot' => 'Layanan Biasa',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.submissions.index', ['search' => '%']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('submissions.data', 1)
                ->where('submissions.data.0.id', $withPercent->id),
            );

        $this->actingAs($admin)
            ->get(route('admin.submissions.index', ['search' => '_']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('submissions.data', 1)
                ->where('submissions.data.0.id', $withUnderscore->id),
            );

        $this->actingAs($admin)
            ->get(route('admin.submissions.index', ['search' => '!']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('submissions.data', 1)
                ->where('submissions.data.0.id', $withBang->id),
            );

        // Karakter `%` di belakang huruf tidak boleh mencocokkan nama biasa secara wildcard
        $this->actingAs($admin)
            ->get(route('admin.submissions.index', ['search' => 'Warga%']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('submissions.data', 0),
            );
    }

    public function test_admin_index_filters_submitted_at_using_wib_timezone_boundaries_around_midnight(): void
    {
        $admin = User::factory()->admin()->create();

        // 2026-12-02 23:59:59 WIB = 2026-12-02 16:59:59 UTC
        $dec2LateWib = ServiceSubmission::factory()->create([
            'submission_number' => 'PPG-20261202-WIB001',
            'submitted_at' => '2026-12-02 16:59:59',
        ]);

        // 2026-12-03 00:00:00 WIB = 2026-12-02 17:00:00 UTC
        $dec3MidnightWib = ServiceSubmission::factory()->create([
            'submission_number' => 'PPG-20261203-WIB002',
            'submitted_at' => '2026-12-02 17:00:00',
        ]);

        // 2026-12-03 23:59:59 WIB = 2026-12-03 16:59:59 UTC
        $dec3LateWib = ServiceSubmission::factory()->create([
            'submission_number' => 'PPG-20261203-WIB003',
            'submitted_at' => '2026-12-03 16:59:59',
        ]);

        // 2026-12-04 00:00:00 WIB = 2026-12-03 17:00:00 UTC
        $dec4MidnightWib = ServiceSubmission::factory()->create([
            'submission_number' => 'PPG-20261204-WIB004',
            'submitted_at' => '2026-12-03 17:00:00',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.submissions.index', [
                'date_from' => '2026-12-03',
                'date_to' => '2026-12-03',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('submissions.data', 2)
                ->where('submissions.data.0.id', $dec3LateWib->id)
                ->where('submissions.data.1.id', $dec3MidnightWib->id),
            );

        $this->actingAs($admin)
            ->get(route('admin.submissions.index', [
                'date_from' => '2026-12-02',
                'date_to' => '2026-12-02',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('submissions.data', 1)
                ->where('submissions.data.0.id', $dec2LateWib->id),
            );

        $this->actingAs($admin)
            ->get(route('admin.submissions.index', [
                'date_from' => '2026-12-04',
                'date_to' => '2026-12-04',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('submissions.data', 1)
                ->where('submissions.data.0.id', $dec4MidnightWib->id),
            );
    }

    public function test_document_upload_created_at_is_exposed_distinctly_across_initial_and_resubmission_documents(): void
    {
        Storage::fake(PrivateSubmissionDocumentStorage::DISK);

        $admin = User::factory()->admin()->create();
        $warga = User::factory()->warga()->create();
        $service = VillageService::factory()->verified($admin)->create(['is_active' => true]);

        $this->travelTo('2026-12-01 08:00:00');

        $this->actingAs($warga)
            ->post(route('resident.submissions.store'), [
                'village_service_id' => $service->id,
                'applicant_name' => $warga->name,
                'applicant_phone' => '081234567890',
                'applicant_address' => 'Dusun Pepe RT 01',
                'documents' => [
                    [
                        'document_label' => 'KTP Tetap',
                        'file' => UploadedFile::fake()->create('ktp.pdf', 80, 'application/pdf'),
                    ],
                    [
                        'document_label' => 'KK Diganti',
                        'file' => UploadedFile::fake()->create('kk-lama.pdf', 80, 'application/pdf'),
                    ],
                ],
            ])
            ->assertRedirect();

        $submission = ServiceSubmission::query()->firstOrFail();
        $keepDoc = $submission->documents()->where('document_label', 'KTP Tetap')->firstOrFail();
        $replaceDoc = $submission->documents()->where('document_label', 'KK Diganti')->firstOrFail();

        $this->travelTo('2026-12-01 09:00:00');
        $this->actingAs($admin)->post(route('admin.submissions.start-review', $submission));
        $this->actingAs($admin)->patch(route('admin.submissions.verify-document', [$submission, $replaceDoc]), [
            'verification_status' => SubmissionDocumentStatus::RevisionNeeded->value,
            'revision_note' => 'Mohon unggah KK yang lebih jelas.',
        ]);
        $this->actingAs($admin)->post(route('admin.submissions.decide', $submission), [
            'decision' => ServiceSubmissionStatus::RevisionRequested->value,
        ]);

        // Warga mengirim ulang pada hari berikutnya: 1 dokumen tetap, 1 dokumen diganti, 1 dokumen ditambah
        $this->travelTo('2026-12-02 14:30:00');
        $this->actingAs($warga)
            ->post(route('resident.submissions.resubmit', $submission), [
                'applicant_name' => $warga->name,
                'applicant_phone' => '081234567890',
                'applicant_address' => 'Dusun Pepe RT 01',
                'replace_documents' => [
                    [
                        'document_id' => $replaceDoc->id,
                        'file' => UploadedFile::fake()->create('kk-baru.pdf', 90, 'application/pdf'),
                    ],
                ],
                'documents' => [
                    [
                        'document_label' => 'Surat Pengantar RT',
                        'file' => UploadedFile::fake()->create('pengantar.pdf', 90, 'application/pdf'),
                    ],
                ],
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('admin.submissions.show', $submission))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('submission.submitted_at', '2026-12-02T14:30:00.000000Z')
                ->has('documents', 3)
                ->where('documents.0.document_label', 'KTP Tetap')
                ->where('documents.0.created_at', '2026-12-01T08:00:00.000000Z')
                ->where('documents.1.document_label', 'KK Diganti')
                ->where('documents.1.created_at', '2026-12-02T14:30:00.000000Z')
                ->where('documents.2.document_label', 'Surat Pengantar RT')
                ->where('documents.2.created_at', '2026-12-02T14:30:00.000000Z')
                ->missing('documents.0.file_path')
                ->missing('documents.0.disk'),
            );

        $this->actingAs($warga)
            ->get(route('resident.submissions.show', $submission))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('documents', 3)
                ->where('documents.0.created_at', '2026-12-01T08:00:00.000000Z')
                ->where('documents.1.created_at', '2026-12-02T14:30:00.000000Z')
                ->where('documents.2.created_at', '2026-12-02T14:30:00.000000Z')
                ->missing('submission.admin_notes')
                ->missing('documents.0.file_path')
                ->missing('documents.0.disk'),
            );
    }
}
