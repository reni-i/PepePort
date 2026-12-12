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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

class ResidentServiceSubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['portal.submissions_enabled' => true]);
    }

    public function test_warga_can_create_submission_with_database_snapshot_private_documents_and_initial_history(): void
    {
        Storage::fake(PrivateSubmissionDocumentStorage::DISK);
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $warga = User::factory()->warga()->create(['name' => 'Siti Pemohon']);

        $service = VillageService::factory()->verified($admin)->create([
            'title' => 'Surat Keterangan Domisili',
            'slug' => 'surat-keterangan-domisili',
            'category' => VillageService::CATEGORY_CERTIFICATE,
            'requirements' => ['KTP pemohon', 'Kartu Keluarga'],
            'procedures' => ['Isi formulir', 'Verifikasi petugas'],
            'is_active' => true,
        ]);

        $this->actingAs($warga)
            ->get(route('resident.submissions.create', $service->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('resident/submissions/create')
                ->where('service.id', $service->id)
                ->where('service.title', 'Surat Keterangan Domisili')
                ->where('applicantDefaults.applicant_name', 'Siti Pemohon'),
            );

        $pdfFile = UploadedFile::fake()->create('ktp-pemohon.pdf', 256, 'application/pdf');
        $pngFile = UploadedFile::fake()->image('kk-pemohon.png', 300, 200);

        $response = $this->actingAs($warga)
            ->post(route('resident.submissions.store'), [
                'village_service_id' => $service->id,
                'applicant_name' => 'Siti Pemohon',
                'applicant_phone' => '081234567890',
                'applicant_address' => 'Dusun Krajan RT 02 RW 01',
                'purpose_notes' => 'Pengajuan surat domisili untuk administrasi kerja.',
                'form_payload' => ['checked_requirements' => ['KTP pemohon']],
                'documents' => [
                    [
                        'document_label' => 'Scan KTP',
                        'requirement_key' => 'req-1',
                        'file' => $pdfFile,
                    ],
                    [
                        'document_label' => 'Foto KK',
                        'requirement_key' => 'req-2',
                        'file' => $pngFile,
                    ],
                ],
                // Percobaan spoofing snapshot, status, nomor, user_id, atau audit
                'user_id' => 9999,
                'submission_number' => 'PPG-PALSU-999999',
                'status' => ServiceSubmissionStatus::Approved->value,
                'service_title_snapshot' => 'Snapshot Palsu Frontend',
                'admin_notes' => 'Disetujui sendiri',
            ]);

        $submission = ServiceSubmission::query()->first();
        $this->assertNotNull($submission);
        $response->assertRedirect(route('resident.submissions.show', $submission));

        $this->assertMatchesRegularExpression('/^PPG-\d{8}-[A-Z0-9]{6}$/', $submission->submission_number);
        $this->assertSame($warga->id, $submission->user_id);
        $this->assertSame($service->id, $submission->village_service_id);
        $this->assertSame('Surat Keterangan Domisili', $submission->service_title_snapshot);
        $this->assertSame('surat-keterangan-domisili', $submission->service_slug_snapshot);
        $this->assertSame(['KTP pemohon', 'Kartu Keluarga'], $submission->service_requirements_snapshot);
        $this->assertSame(['Isi formulir', 'Verifikasi petugas'], $submission->service_procedures_snapshot);
        $this->assertSame(ServiceSubmissionStatus::Submitted, $submission->status);
        $this->assertNull($submission->admin_notes);
        $this->assertNotNull($submission->submitted_at);

        $documents = $submission->documents()->get();
        $this->assertCount(2, $documents);

        foreach ($documents as $doc) {
            $this->assertSame('local', $doc->disk);
            $this->assertStringStartsWith("submissions/{$submission->id}/", $doc->file_path);
            $this->assertSame(SubmissionDocumentStatus::Pending, $doc->verification_status);
            Storage::disk('local')->assertExists($doc->file_path);
            Storage::disk('public')->assertMissing($doc->file_path);
        }

        $histories = $submission->histories()->get();
        $this->assertCount(1, $histories);
        $this->assertNull($histories[0]->from_status);
        $this->assertSame(ServiceSubmissionStatus::Submitted, $histories[0]->to_status);
        $this->assertSame($warga->id, $histories[0]->actor_id);
        $this->assertSame(UserRole::Warga->value, $histories[0]->actor_role);
    }

    public function test_submission_fails_for_unverified_inactive_or_trashed_services_and_blocks_admin_applicant(): void
    {
        $admin = User::factory()->admin()->create();
        $warga = User::factory()->warga()->create();

        $unverified = VillageService::factory()->create([
            'slug' => 'layanan-belum-verifikasi',
            'is_active' => true,
            'is_verified' => false,
        ]);

        $inactive = VillageService::factory()->verified($admin)->inactive()->create([
            'slug' => 'layanan-nonaktif',
        ]);

        $trashed = VillageService::factory()->verified($admin)->create([
            'slug' => 'layanan-terhapus',
            'is_active' => true,
        ]);
        $trashed->delete();

        $verified = VillageService::factory()->verified($admin)->create([
            'slug' => 'layanan-sah',
            'is_active' => true,
        ]);

        foreach ([$unverified, $inactive, $trashed] as $blockedService) {
            $this->actingAs($warga)
                ->get(route('resident.submissions.create', $blockedService->slug))
                ->assertNotFound();

            $this->actingAs($warga)
                ->post(route('resident.submissions.store'), [
                    'village_service_id' => $blockedService->id,
                    'applicant_name' => $warga->name,
                    'applicant_phone' => '081234567890',
                    'applicant_address' => 'Alamat Warga',
                ])
                ->assertSessionHasErrors(['village_service_id']);
        }

        // Admin tidak boleh menggunakan endpoint pengajuan warga.
        $this->actingAs($admin)->get(route('resident.submissions.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('resident.submissions.create', $verified->slug))->assertForbidden();
        $this->actingAs($admin)->post(route('resident.submissions.store'), [
            'village_service_id' => $verified->id,
            'applicant_name' => $admin->name,
            'applicant_phone' => '081234567890',
            'applicant_address' => 'Alamat Admin',
        ])->assertForbidden();

        $this->assertDatabaseCount('service_submissions', 0);
    }

    public function test_authorization_isolates_submissions_and_documents_between_users(): void
    {
        Storage::fake(PrivateSubmissionDocumentStorage::DISK);

        $wargaA = User::factory()->warga()->create();
        $wargaB = User::factory()->warga()->create();
        $unverifiedWarga = User::factory()->warga()->unverified()->create();
        $admin = User::factory()->admin()->create();

        $service = VillageService::factory()->verified($admin)->create();

        $submissionA = ServiceSubmission::factory()->create([
            'user_id' => $wargaA->id,
            'village_service_id' => $service->id,
            'admin_notes' => 'Catatan rahasia proses internal',
        ]);

        $submissionB = ServiceSubmission::factory()->create([
            'user_id' => $wargaB->id,
            'village_service_id' => $service->id,
        ]);

        $docA = ServiceSubmissionDocument::factory()->create([
            'service_submission_id' => $submissionA->id,
        ]);
        $docB = ServiceSubmissionDocument::factory()->create([
            'service_submission_id' => $submissionB->id,
        ]);

        // Guest -> login
        $this->get(route('resident.submissions.index'))->assertRedirect(route('login'));
        $this->get(route('resident.submissions.show', $submissionA))->assertRedirect(route('login'));
        $this->get(route('resident.submissions.documents.download', [$submissionA, $docA]))->assertRedirect(route('login'));

        // Unverified user -> verification.notice
        $this->actingAs($unverifiedWarga)->get(route('resident.submissions.index'))->assertRedirect(route('verification.notice'));

        // Daftar hanya menampilkan pengajuan milik warga yang login
        $this->actingAs($wargaA)
            ->get(route('resident.submissions.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('resident/submissions/index')
                ->has('submissions.data', 1)
                ->where('submissions.data.0.id', $submissionA->id),
            );

        // Detail pengajuan sendiri tidak pernah menyertakan `admin_notes` maupun `disk`/`file_path`
        $this->actingAs($wargaA)
            ->get(route('resident.submissions.show', $submissionA))
            ->assertOk()
            ->assertDontSee('Catatan rahasia proses internal', false)
            ->assertInertia(fn (Assert $page) => $page
                ->component('resident/submissions/show')
                ->where('submission.id', $submissionA->id)
                ->missing('submission.admin_notes')
                ->has('documents', 1)
                ->missing('documents.0.file_path')
                ->missing('documents.0.disk'),
            );

        // Warga B ditolak melihat detail maupun mengunduh dokumen milik Warga A
        $this->actingAs($wargaB)->get(route('resident.submissions.show', $submissionA))->assertForbidden();
        $this->actingAs($wargaB)->get(route('resident.submissions.documents.download', [$submissionA, $docA]))->assertForbidden();

        // Dokumen yang bukan milik submission pada URL juga ditolak
        $this->actingAs($wargaA)->get(route('resident.submissions.documents.download', [$submissionA, $docB]))->assertForbidden();
    }

    public function test_resubmission_updates_status_preserves_unreplaced_documents_cleans_old_files_and_blocks_invalid_states(): void
    {
        Storage::fake(PrivateSubmissionDocumentStorage::DISK);

        $admin = User::factory()->admin()->create();
        $warga = User::factory()->warga()->create();
        $otherWarga = User::factory()->warga()->create();
        $storage = app(PrivateSubmissionDocumentStorage::class);

        $submission = ServiceSubmission::factory()
            ->withStatus(ServiceSubmissionStatus::RevisionRequested, $admin, 'Mohon perjelas foto KK.')
            ->create([
                'user_id' => $warga->id,
            ]);

        $keepStored = $storage->storeForSubmission(
            UploadedFile::fake()->create('ktp-tetap.pdf', 100, 'application/pdf'),
            $submission->id,
        );
        $replaceStored = $storage->storeForSubmission(
            UploadedFile::fake()->image('kk-buram.jpg', 200, 200),
            $submission->id,
        );

        $keepDoc = new ServiceSubmissionDocument(['document_label' => 'Scan KTP']);
        $keepDoc->service_submission_id = $submission->id;
        $keepDoc->disk = $keepStored['disk'];
        $keepDoc->file_path = $keepStored['file_path'];
        $keepDoc->original_name = $keepStored['original_name'];
        $keepDoc->mime_type = $keepStored['mime_type'];
        $keepDoc->file_size = $keepStored['file_size'];
        $keepDoc->verification_status = SubmissionDocumentStatus::Accepted;
        $keepDoc->save();

        $replaceDoc = new ServiceSubmissionDocument(['document_label' => 'Foto KK']);
        $replaceDoc->service_submission_id = $submission->id;
        $replaceDoc->disk = $replaceStored['disk'];
        $replaceDoc->file_path = $replaceStored['file_path'];
        $replaceDoc->original_name = $replaceStored['original_name'];
        $replaceDoc->mime_type = $replaceStored['mime_type'];
        $replaceDoc->file_size = $replaceStored['file_size'];
        $replaceDoc->verification_status = SubmissionDocumentStatus::RevisionNeeded;
        $replaceDoc->revision_note = 'Foto terlalu gelap.';
        $replaceDoc->save();

        // Warga lain tidak dapat resubmit
        $this->actingAs($otherWarga)
            ->post(route('resident.submissions.resubmit', $submission), [
                'applicant_name' => 'Peretas',
                'applicant_phone' => '0811111111',
                'applicant_address' => 'Alamat Palsu',
            ])
            ->assertForbidden();

        // Pemilik resubmit dengan mengganti 1 dokumen & menambah 1 dokumen baru, sekaligus mencoba spoofing status
        $replacementFile = UploadedFile::fake()->image('kk-jelas.png', 500, 400);
        $addedFile = UploadedFile::fake()->create('pengantar-rt.pdf', 120, 'application/pdf');

        $this->actingAs($warga)
            ->post(route('resident.submissions.resubmit', $submission), [
                'applicant_name' => $warga->name,
                'applicant_phone' => '081299998888',
                'applicant_address' => 'Alamat Baru RT 03',
                'purpose_notes' => 'Perbaikan dokumen selesai.',
                'status' => ServiceSubmissionStatus::Approved->value,
                'admin_notes' => 'Disetujui sendiri',
                'replace_documents' => [
                    [
                        'document_id' => $replaceDoc->id,
                        'document_label' => 'Foto KK Terbaru',
                        'file' => $replacementFile,
                    ],
                ],
                'documents' => [
                    [
                        'document_label' => 'Surat Pengantar RT',
                        'file' => $addedFile,
                    ],
                ],
            ])
            ->assertRedirect(route('resident.submissions.show', $submission));

        $fresh = $submission->fresh();
        $this->assertNotNull($fresh);
        $this->assertSame(ServiceSubmissionStatus::Resubmitted, $fresh->status);
        $this->assertSame('081299998888', $fresh->applicant_phone);
        $this->assertSame('Mohon perjelas foto KK.', $fresh->admin_notes);

        // Dokumen lama yang tidak diganti tetap utuh di disk
        Storage::disk('local')->assertExists($keepDoc->file_path);

        // File lama yang diganti telah dihapus, file baru ada, status dokumen reset menjadi Pending
        Storage::disk('local')->assertMissing($replaceStored['file_path']);
        $updatedReplaceDoc = $replaceDoc->fresh();
        $this->assertNotNull($updatedReplaceDoc);
        $this->assertSame('Foto KK Terbaru', $updatedReplaceDoc->document_label);
        $this->assertSame(SubmissionDocumentStatus::Pending, $updatedReplaceDoc->verification_status);
        $this->assertNull($updatedReplaceDoc->revision_note);
        Storage::disk('local')->assertExists($updatedReplaceDoc->file_path);

        // Total dokumen sekarang 3 (2 lama + 1 baru)
        $this->assertSame(3, $fresh->documents()->count());

        // History resubmit tercatat dengan aktor warga
        $latestHistory = $fresh->histories()->get()->last();
        $this->assertNotNull($latestHistory);
        $this->assertSame(ServiceSubmissionStatus::RevisionRequested, $latestHistory->from_status);
        $this->assertSame(ServiceSubmissionStatus::Resubmitted, $latestHistory->to_status);
        $this->assertSame($warga->id, $latestHistory->actor_id);
        $this->assertSame(UserRole::Warga->value, $latestHistory->actor_role);

        // Warga tidak dapat resubmit lagi ketika status sudah menjadi `resubmitted` atau status non-revisi lainnya
        $this->actingAs($warga)
            ->post(route('resident.submissions.resubmit', $fresh), [
                'applicant_name' => $warga->name,
                'applicant_phone' => '081299998888',
                'applicant_address' => 'Alamat Baru',
            ])
            ->assertForbidden();
    }

    public function test_document_limits_and_transaction_rollback_prevent_orphan_files_or_excess_uploads(): void
    {
        Storage::fake(PrivateSubmissionDocumentStorage::DISK);

        $admin = User::factory()->admin()->create();
        $warga = User::factory()->warga()->create();
        $service = VillageService::factory()->verified($admin)->create();

        // Uji batas 10 dokumen pada resubmission dengan memperhitungkan dokumen lama
        $submission = ServiceSubmission::factory()
            ->withStatus(ServiceSubmissionStatus::RevisionRequested, $admin, 'Tambahkan berkas.')
            ->create(['user_id' => $warga->id]);

        for ($i = 1; $i <= 8; $i++) {
            ServiceSubmissionDocument::factory()->create([
                'service_submission_id' => $submission->id,
            ]);
        }

        $this->actingAs($warga)
            ->post(route('resident.submissions.resubmit', $submission), [
                'applicant_name' => $warga->name,
                'applicant_phone' => '081234567890',
                'applicant_address' => 'Alamat Uji',
                'documents' => [
                    ['document_label' => 'Doc 9', 'file' => UploadedFile::fake()->create('d9.pdf', 50, 'application/pdf')],
                    ['document_label' => 'Doc 10', 'file' => UploadedFile::fake()->create('d10.pdf', 50, 'application/pdf')],
                    ['document_label' => 'Doc 11', 'file' => UploadedFile::fake()->create('d11.pdf', 50, 'application/pdf')],
                ],
            ])
            ->assertSessionHasErrors(['documents']);

        $this->assertSame(8, $submission->documents()->count());

        // Simulasikan kegagalan DB saat pembuatan metadata dokumen -> file yang sudah tersimpan wajib dibersihkan
        DB::listen(static function ($query): void {
            if (str_contains($query->sql, 'insert into "service_submission_documents"') || str_contains($query->sql, 'insert into `service_submission_documents`')) {
                throw new RuntimeException('Simulated database insert failure.');
            }
        });

        try {
            $this->withoutExceptionHandling()
                ->actingAs($warga)
                ->post(route('resident.submissions.store'), [
                    'village_service_id' => $service->id,
                    'applicant_name' => $warga->name,
                    'applicant_phone' => '081234567890',
                    'applicant_address' => 'Alamat Uji',
                    'documents' => [
                        [
                            'document_label' => 'KTP',
                            'file' => UploadedFile::fake()->create('ktp.pdf', 100, 'application/pdf'),
                        ],
                    ],
                ]);
            $this->fail('Expected RuntimeException during simulated DB failure.');
        } catch (RuntimeException) {
            $this->addToAssertionCount(1);
        }

        // Pastikan seluruh file baru pada disk `local` dibersihkan dan tidak ada pengajuan baru tersisa
        $this->assertSame([], Storage::disk('local')->allFiles('submissions'));
        $this->assertSame(1, ServiceSubmission::query()->count());
    }

    public function test_private_document_download_sets_security_headers_and_blocks_missing_or_invalid_storage_files(): void
    {
        Storage::fake(PrivateSubmissionDocumentStorage::DISK);
        Storage::fake('public');

        $warga = User::factory()->warga()->create();
        $storage = app(PrivateSubmissionDocumentStorage::class);

        $submission = ServiceSubmission::factory()->create([
            'user_id' => $warga->id,
        ]);

        $stored = $storage->storeForSubmission(
            UploadedFile::fake()->create("surat/rahasia\nktp.pdf", 120, 'application/pdf'),
            $submission->id,
        );

        $document = new ServiceSubmissionDocument(['document_label' => 'KTP Pemohon']);
        $document->service_submission_id = $submission->id;
        $document->disk = $stored['disk'];
        $document->file_path = $stored['file_path'];
        $document->original_name = "ktp\"pribadi\r\n.pdf";
        $document->mime_type = $stored['mime_type'];
        $document->file_size = $stored['file_size'];
        $document->save();

        $downloadResponse = $this->actingAs($warga)
            ->get(route('resident.submissions.documents.download', [$submission, $document]))
            ->assertOk();

        $downloadResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $cacheControl = (string) $downloadResponse->headers->get('Cache-Control');
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('no-store', $cacheControl);
        $disposition = (string) $downloadResponse->headers->get('Content-Disposition');
        $this->assertStringContainsString('attachment', $disposition);
        $this->assertStringNotContainsString("\n", $disposition);

        // File hilang pada disk -> 404
        Storage::disk('local')->delete($stored['file_path']);
        $this->actingAs($warga)
            ->get(route('resident.submissions.documents.download', [$submission, $document]))
            ->assertNotFound();

        // Disk selain `local` (mis. `public`) ditolak -> 404
        $publicFile = UploadedFile::fake()->create('public.pdf', 50, 'application/pdf')->store('submissions/1', 'public');
        $invalidDiskDoc = ServiceSubmissionDocument::factory()->create([
            'service_submission_id' => $submission->id,
            'disk' => 'public',
            'file_path' => is_string($publicFile) ? $publicFile : 'submissions/1/public.pdf',
        ]);

        $this->actingAs($warga)
            ->get(route('resident.submissions.documents.download', [$submission, $invalidDiskDoc]))
            ->assertNotFound();

        // Path traversal pada database ditolak -> 404
        $traversalDoc = ServiceSubmissionDocument::factory()->create([
            'service_submission_id' => $submission->id,
            'disk' => 'local',
            'file_path' => '../.env',
        ]);

        $this->actingAs($warga)
            ->get(route('resident.submissions.documents.download', [$submission, $traversalDoc]))
            ->assertNotFound();
    }

    public function test_resident_submission_detail_never_exposes_admin_notes_across_all_statuses(): void
    {
        $admin = User::factory()->admin()->create();
        $warga = User::factory()->warga()->create();
        $sensitiveNote = 'Catatan internal rahasia petugas: perlu verifikasi ulang arsip kependudukan.';

        $submission = ServiceSubmission::factory()->create([
            'user_id' => $warga->id,
            'admin_notes' => $sensitiveNote,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);

        $document = ServiceSubmissionDocument::factory()->create([
            'service_submission_id' => $submission->id,
            'document_label' => 'Kartu Keluarga',
            'verification_status' => SubmissionDocumentStatus::RevisionNeeded,
            'revision_note' => 'Foto KK mohon diperjelas.',
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ]);

        ServiceSubmissionHistory::factory()->create([
            'service_submission_id' => $submission->id,
            'from_status' => null,
            'to_status' => ServiceSubmissionStatus::Submitted,
            'actor_id' => $warga->id,
            'actor_role' => UserRole::Warga->value,
            'note' => 'Pengajuan layanan dikirim oleh pemohon.',
        ]);

        $statuses = ServiceSubmissionStatus::cases();
        $this->assertCount(7, $statuses);

        foreach ($statuses as $status) {
            $submission->status = $status;
            $submission->completed_at = $status === ServiceSubmissionStatus::Completed ? now() : null;
            $submission->save();

            $response = $this->actingAs($warga)
                ->get(route('resident.submissions.show', $submission))
                ->assertOk();

            $response->assertDontSee($sensitiveNote, false);
            $response->assertInertia(fn (Assert $page) => $page
                ->component('resident/submissions/show')
                ->where('submission.id', $submission->id)
                ->where('submission.submission_number', $submission->submission_number)
                ->where('submission.status', $status->value)
                ->where('submission.can_resubmit', $status === ServiceSubmissionStatus::RevisionRequested)
                ->missing('submission.admin_notes')
                ->missing('submission.reviewed_by')
                ->has('documents', 1)
                ->where('documents.0.id', $document->id)
                ->where('documents.0.document_label', 'Kartu Keluarga')
                ->where('documents.0.revision_note', 'Foto KK mohon diperjelas.')
                ->missing('documents.0.file_path')
                ->missing('documents.0.disk')
                ->missing('documents.0.verified_by')
                ->has('histories', 1)
                ->where('histories.0.note', 'Pengajuan layanan dikirim oleh pemohon.')
                ->missing('histories.0.actor_id'),
            );
        }
    }

    public function test_empty_state_validation_errors_and_intended_redirect_work_for_resident_frontend_routes(): void
    {
        $admin = User::factory()->admin()->create();
        $warga = User::factory()->warga()->create([
            'password' => 'password123',
        ]);
        $service = VillageService::factory()->verified($admin)->create([
            'slug' => 'surat-keterangan-usaha',
            'is_active' => true,
        ]);

        // Empty state daftar pengajuan saat warga belum memiliki pengajuan
        $this->actingAs($warga)
            ->get(route('resident.submissions.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('resident/submissions/index')
                ->has('submissions.data', 0)
                ->where('submissions.total', 0)
                ->where('filters.status', 'all'),
            );

        // Halaman detail layanan publik merender halaman dan menyertakan slug untuk CTA
        $this->get(route('layanan.show', $service->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/layanan/show')
                ->where('service.slug', $service->slug),
            );

        // Validasi form ketika field wajib kosong dan file melebihi batas/format tidak valid
        $this->actingAs($warga)
            ->post(route('resident.submissions.store'), [
                'village_service_id' => $service->id,
                'applicant_name' => '',
                'applicant_phone' => '',
                'applicant_address' => '',
                'documents' => [
                    [
                        'document_label' => 'Lampiran Terlalu Besar',
                        'file' => UploadedFile::fake()->create('lampiran.pdf', 6000, 'application/pdf'),
                    ],
                ],
            ])
            ->assertSessionHasErrors([
                'applicant_name',
                'applicant_phone',
                'applicant_address',
                'documents.0.file',
            ]);
    }

    public function test_guest_is_redirected_to_login_with_intended_url_and_resumes_to_submission_create(): void
    {
        $admin = User::factory()->admin()->create();
        $warga = User::factory()->warga()->create([
            'password' => 'password123',
        ]);
        $service = VillageService::factory()->verified($admin)->create([
            'slug' => 'surat-keterangan-usaha',
            'is_active' => true,
        ]);

        // Pengunjung yang belum login diarahkan ke login dengan intended URL kembali ke form pengajuan
        $this->get(route('resident.submissions.create', $service->slug))
            ->assertRedirect(route('login'));

        $this->post(route('login.store'), [
            'email' => $warga->email,
            'password' => 'password123',
        ])->assertRedirect(route('resident.submissions.create', $service->slug));
    }

    public function test_archived_submission_is_blocked_for_resident_until_restored_with_ownership_isolated(): void
    {
        Storage::fake(PrivateSubmissionDocumentStorage::DISK);

        $admin = User::factory()->admin()->create();
        $wargaA = User::factory()->warga()->create();
        $wargaB = User::factory()->warga()->create();
        $storage = app(PrivateSubmissionDocumentStorage::class);

        $submission = ServiceSubmission::factory()
            ->withStatus(ServiceSubmissionStatus::RevisionRequested, $admin)
            ->create([
                'user_id' => $wargaA->id,
            ]);

        $stored = $storage->storeForSubmission(
            UploadedFile::fake()->create('ktp-pemilik.pdf', 100, 'application/pdf'),
            $submission->id,
        );

        $document = new ServiceSubmissionDocument(['document_label' => 'KTP Pemilik']);
        $document->service_submission_id = $submission->id;
        $document->disk = $stored['disk'];
        $document->file_path = $stored['file_path'];
        $document->original_name = $stored['original_name'];
        $document->mime_type = $stored['mime_type'];
        $document->file_size = $stored['file_size'];
        $document->save();

        // Admin mengarsipkan pengajuan (soft delete)
        $this->actingAs($admin)
            ->delete(route('admin.submissions.destroy', $submission))
            ->assertRedirect(route('admin.submissions.index'));

        // Warga pemilik tidak dapat melihat daftar, detail, download, maupun resubmit pengajuan terarsip
        $this->actingAs($wargaA)
            ->get(route('resident.submissions.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('submissions.data', 0),
            );

        $this->actingAs($wargaA)
            ->get(route('resident.submissions.show', $submission))
            ->assertNotFound();

        $this->actingAs($wargaA)
            ->get(route('resident.submissions.documents.download', [$submission, $document]))
            ->assertNotFound();

        $this->actingAs($wargaA)
            ->post(route('resident.submissions.resubmit', $submission), [
                'applicant_name' => $wargaA->name,
                'applicant_phone' => '08123456789',
                'applicant_address' => 'Alamat Uji',
            ])
            ->assertNotFound();

        // Admin memulihkan pengajuan dari arsip
        $this->actingAs($admin)
            ->post(route('admin.submissions.restore', $submission))
            ->assertRedirect();

        // Pemilik kembali dapat mengakses detail dan mengunduh dokumen, termasuk `created_at` dokumen
        $this->actingAs($wargaA)
            ->get(route('resident.submissions.show', $submission))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('submission.id', $submission->id)
                ->has('documents', 1)
                ->where('documents.0.created_at', $document->created_at?->toISOString()),
            );

        $this->actingAs($wargaA)
            ->get(route('resident.submissions.documents.download', [$submission, $document]))
            ->assertOk();

        // Isolasi kepemilikan antarwarga tetap berlaku setelah restore
        $this->actingAs($wargaB)
            ->get(route('resident.submissions.show', $submission))
            ->assertForbidden();

        $this->actingAs($wargaB)
            ->get(route('resident.submissions.documents.download', [$submission, $document]))
            ->assertForbidden();
    }
}
