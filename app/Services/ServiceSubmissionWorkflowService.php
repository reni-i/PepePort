<?php

namespace App\Services;

use App\Enums\ServiceSubmissionStatus;
use App\Enums\SubmissionDocumentStatus;
use App\Enums\UserRole;
use App\Models\ServiceSubmission;
use App\Models\ServiceSubmissionDocument;
use App\Models\ServiceSubmissionHistory;
use App\Models\User;
use App\Models\VillageService;
use App\Services\Media\PrivateSubmissionDocumentStorage;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

/**
 * Mengelola alur transaksi pengajuan layanan warga beserta sinkronisasi
 * penyimpanan dokumen privat pada disk `local` dan pencatatan riwayat status.
 */
class ServiceSubmissionWorkflowService
{
    public function __construct(public PrivateSubmissionDocumentStorage $documentStorage) {}

    /**
     * Buat pengajuan layanan baru oleh warga dalam satu transaksi atomik.
     *
     * @param  array{
     *     applicant_name?: string|null,
     *     applicant_phone: string,
     *     applicant_address: string,
     *     purpose_notes?: string|null,
     *     form_payload?: array<string, mixed>,
     * }  $data
     * @param  list<array{
     *     file: UploadedFile,
     *     document_label: string,
     *     requirement_key?: string|null,
     * }>  $documents
     */
    public function createSubmission(
        User $applicant,
        VillageService $service,
        array $data,
        array $documents = [],
    ): ServiceSubmission {
        if (! $applicant->isWarga()) {
            throw new AuthorizationException('Hanya akun warga yang dapat membuat pengajuan layanan.');
        }

        if (count($documents) > PrivateSubmissionDocumentStorage::MAX_DOCUMENTS_PER_SUBMISSION) {
            throw new InvalidArgumentException('Jumlah dokumen melebihi batas maksimal 10 berkas per pengajuan.');
        }

        $storedPaths = [];

        try {
            $submission = DB::transaction(function () use ($applicant, $service, $data, $documents, &$storedPaths): ServiceSubmission {
                $activeService = VillageService::query()
                    ->whereKey($service->id)
                    ->where('is_active', true)
                    ->where('is_verified', true)
                    ->firstOrFail();

                $applicantName = is_string($data['applicant_name'] ?? null) && trim($data['applicant_name']) !== ''
                    ? trim($data['applicant_name'])
                    : $applicant->name;

                $submission = new ServiceSubmission([
                    'applicant_name' => $applicantName,
                    'applicant_phone' => trim($data['applicant_phone']),
                    'applicant_address' => trim($data['applicant_address']),
                    'purpose_notes' => isset($data['purpose_notes']) && trim($data['purpose_notes']) !== ''
                        ? trim($data['purpose_notes'])
                        : null,
                    'form_payload' => $data['form_payload'] ?? [],
                ]);

                $submission->submission_number = ServiceSubmission::generateSubmissionNumber();
                $submission->user_id = $applicant->id;
                $submission->village_service_id = $activeService->id;
                $submission->service_title_snapshot = $activeService->title;
                $submission->service_slug_snapshot = $activeService->slug;
                $submission->service_category_snapshot = $activeService->category;
                $submission->service_requirements_snapshot = $activeService->requirements;
                $submission->service_procedures_snapshot = $activeService->procedures;
                $submission->status = ServiceSubmissionStatus::Submitted;
                $submission->submitted_at = now();
                $submission->save();

                foreach ($documents as $docInput) {
                    $stored = $this->documentStorage->storeForSubmission($docInput['file'], $submission->id);
                    $storedPaths[] = $stored['file_path'];

                    $document = new ServiceSubmissionDocument([
                        'document_label' => trim($docInput['document_label']),
                        'requirement_key' => isset($docInput['requirement_key']) && trim($docInput['requirement_key']) !== ''
                            ? trim($docInput['requirement_key'])
                            : null,
                    ]);

                    $document->service_submission_id = $submission->id;
                    $document->disk = $stored['disk'];
                    $document->file_path = $stored['file_path'];
                    $document->original_name = $stored['original_name'];
                    $document->mime_type = $stored['mime_type'];
                    $document->file_size = $stored['file_size'];
                    $document->verification_status = SubmissionDocumentStatus::Pending;
                    $document->save();
                }

                $history = new ServiceSubmissionHistory;
                $history->service_submission_id = $submission->id;
                $history->from_status = null;
                $history->to_status = ServiceSubmissionStatus::Submitted;
                $history->actor_id = $applicant->id;
                $history->actor_role = UserRole::Warga->value;
                $history->note = 'Pengajuan layanan dikirim oleh pemohon.';
                $history->created_at = now();
                $history->save();

                return $submission;
            });
        } catch (Throwable $exception) {
            foreach ($storedPaths as $storedPath) {
                $this->documentStorage->delete($storedPath);
            }

            throw $exception;
        }

        return $submission->fresh(['documents', 'histories']) ?? $submission;
    }

    /**
     * Kirim ulang pengajuan berstatus `revision_requested` menjadi `resubmitted`.
     * File baru dibersihkan jika transaksi gagal; file lama yang diganti baru dihapus setelah commit sukses.
     *
     * @param  array{
     *     applicant_name?: string|null,
     *     applicant_phone: string,
     *     applicant_address: string,
     *     purpose_notes?: string|null,
     *     form_payload?: array<string, mixed>,
     * }  $data
     * @param  list<array{
     *     document_id: int,
     *     file: UploadedFile,
     *     document_label?: string|null,
     * }>  $replacements
     * @param  list<array{
     *     file: UploadedFile,
     *     document_label: string,
     *     requirement_key?: string|null,
     * }>  $newDocuments
     */
    public function resubmitSubmission(
        User $applicant,
        ServiceSubmission $submission,
        array $data,
        array $replacements = [],
        array $newDocuments = [],
    ): ServiceSubmission {
        if (! $applicant->isWarga()) {
            throw new AuthorizationException('Hanya akun warga pemilik pengajuan yang dapat mengirim ulang.');
        }

        $newStoredPaths = [];
        $oldPathsToDelete = [];

        try {
            $updated = DB::transaction(function () use (
                $applicant,
                $submission,
                $data,
                $replacements,
                $newDocuments,
                &$newStoredPaths,
                &$oldPathsToDelete,
            ): ServiceSubmission {
                $lockedSubmission = ServiceSubmission::query()
                    ->whereKey($submission->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedSubmission->user_id !== $applicant->id) {
                    throw new AuthorizationException('Anda tidak berhak mengirim ulang pengajuan milik warga lain.');
                }

                $fromStatus = $lockedSubmission->status;

                if (! $fromStatus->canTransitionTo(ServiceSubmissionStatus::Resubmitted)) {
                    throw ValidationException::withMessages([
                        'status' => 'Pengajuan hanya dapat dikirim ulang ketika berstatus Perlu Perbaikan.',
                    ]);
                }

                $existingCount = $lockedSubmission->documents()->count();

                if (($existingCount + count($newDocuments)) > PrivateSubmissionDocumentStorage::MAX_DOCUMENTS_PER_SUBMISSION) {
                    throw ValidationException::withMessages([
                        'documents' => 'Total dokumen pengajuan tidak boleh melebihi 10 berkas.',
                    ]);
                }

                $applicantName = is_string($data['applicant_name'] ?? null) && trim($data['applicant_name']) !== ''
                    ? trim($data['applicant_name'])
                    : $lockedSubmission->applicant_name;

                $lockedSubmission->fill([
                    'applicant_name' => $applicantName,
                    'applicant_phone' => trim($data['applicant_phone']),
                    'applicant_address' => trim($data['applicant_address']),
                    'purpose_notes' => isset($data['purpose_notes']) && trim($data['purpose_notes']) !== ''
                        ? trim($data['purpose_notes'])
                        : null,
                    'form_payload' => $data['form_payload'] ?? $lockedSubmission->form_payload,
                ]);
                $lockedSubmission->status = ServiceSubmissionStatus::Resubmitted;
                $lockedSubmission->submitted_at = now();
                $lockedSubmission->save();

                foreach ($replacements as $replacement) {
                    $existingDoc = ServiceSubmissionDocument::query()
                        ->where('service_submission_id', $lockedSubmission->id)
                        ->whereKey($replacement['document_id'])
                        ->first();

                    if ($existingDoc === null) {
                        throw ValidationException::withMessages([
                            'replace_documents' => 'Dokumen yang akan diganti tidak ditemukan pada pengajuan ini.',
                        ]);
                    }

                    $stored = $this->documentStorage->storeForSubmission($replacement['file'], $lockedSubmission->id);
                    $newStoredPaths[] = $stored['file_path'];

                    if ($existingDoc->file_path !== '') {
                        $oldPathsToDelete[] = $existingDoc->file_path;
                    }

                    if (
                        isset($replacement['document_label'])
                        && trim($replacement['document_label']) !== ''
                    ) {
                        $existingDoc->document_label = trim($replacement['document_label']);
                    }

                    $existingDoc->disk = $stored['disk'];
                    $existingDoc->file_path = $stored['file_path'];
                    $existingDoc->original_name = $stored['original_name'];
                    $existingDoc->mime_type = $stored['mime_type'];
                    $existingDoc->file_size = $stored['file_size'];
                    $existingDoc->verification_status = SubmissionDocumentStatus::Pending;
                    $existingDoc->revision_note = null;
                    $existingDoc->verified_by = null;
                    $existingDoc->verified_at = null;
                    $existingDoc->created_at = now();
                    $existingDoc->save();
                }

                foreach ($newDocuments as $docInput) {
                    $stored = $this->documentStorage->storeForSubmission($docInput['file'], $lockedSubmission->id);
                    $newStoredPaths[] = $stored['file_path'];

                    $document = new ServiceSubmissionDocument([
                        'document_label' => trim($docInput['document_label']),
                        'requirement_key' => isset($docInput['requirement_key']) && trim($docInput['requirement_key']) !== ''
                            ? trim($docInput['requirement_key'])
                            : null,
                    ]);

                    $document->service_submission_id = $lockedSubmission->id;
                    $document->disk = $stored['disk'];
                    $document->file_path = $stored['file_path'];
                    $document->original_name = $stored['original_name'];
                    $document->mime_type = $stored['mime_type'];
                    $document->file_size = $stored['file_size'];
                    $document->verification_status = SubmissionDocumentStatus::Pending;
                    $document->save();
                }

                $history = new ServiceSubmissionHistory;
                $history->service_submission_id = $lockedSubmission->id;
                $history->from_status = $fromStatus;
                $history->to_status = ServiceSubmissionStatus::Resubmitted;
                $history->actor_id = $applicant->id;
                $history->actor_role = UserRole::Warga->value;
                $history->note = 'Pengajuan diperbaiki dan dikirim ulang oleh pemohon.';
                $history->created_at = now();
                $history->save();

                return $lockedSubmission;
            });
        } catch (Throwable $exception) {
            foreach ($newStoredPaths as $storedPath) {
                $this->documentStorage->delete($storedPath);
            }

            throw $exception;
        }

        foreach ($oldPathsToDelete as $oldPath) {
            $this->documentStorage->delete($oldPath);
        }

        return $updated->fresh(['documents', 'histories']) ?? $updated;
    }

    /**
     * Mulai pemeriksaan pengajuan warga oleh admin (`submitted` atau `resubmitted` -> `under_review`).
     */
    public function startReview(
        User $admin,
        ServiceSubmission $submission,
        ?string $publicNote = null,
    ): ServiceSubmission {
        if (! $admin->isAdmin()) {
            throw new AuthorizationException('Hanya akun admin yang dapat memulai pemeriksaan pengajuan.');
        }

        $cleanPublicNote = $this->normalizeOptionalText($publicNote);

        $updated = DB::transaction(function () use ($admin, $submission, $cleanPublicNote): ServiceSubmission {
            $lockedSubmission = $this->lockActiveSubmissionForAdmin($submission->id);
            $fromStatus = $lockedSubmission->status;

            if (! $fromStatus->canTransitionTo(ServiceSubmissionStatus::UnderReview)) {
                throw ValidationException::withMessages([
                    'status' => 'Pemeriksaan hanya dapat dimulai dari status Diajukan atau Diajukan Ulang.',
                ]);
            }

            $lockedSubmission->status = ServiceSubmissionStatus::UnderReview;
            $lockedSubmission->reviewed_by = $admin->id;
            $lockedSubmission->reviewed_at = now();
            $lockedSubmission->save();

            $this->recordHistory(
                submission: $lockedSubmission,
                fromStatus: $fromStatus,
                toStatus: ServiceSubmissionStatus::UnderReview,
                actor: $admin,
                actorRole: UserRole::Admin,
                note: $cleanPublicNote ?? 'Pemeriksaan pengajuan dimulai oleh petugas desa.',
            );

            return $lockedSubmission;
        });

        return $updated->fresh(['applicant', 'reviewer', 'documents.verifier', 'histories.actor']) ?? $updated;
    }

    /**
     * Verifikasi atau minta perbaikan satu dokumen persyaratan oleh admin saat status `under_review`.
     */
    public function verifyDocument(
        User $admin,
        ServiceSubmission $submission,
        ServiceSubmissionDocument $document,
        SubmissionDocumentStatus $status,
        ?string $revisionNote = null,
    ): ServiceSubmissionDocument {
        if (! $admin->isAdmin()) {
            throw new AuthorizationException('Hanya akun admin yang dapat memverifikasi dokumen pengajuan.');
        }

        if (! in_array($status, [SubmissionDocumentStatus::Accepted, SubmissionDocumentStatus::RevisionNeeded], true)) {
            throw ValidationException::withMessages([
                'verification_status' => 'Status verifikasi dokumen harus Diterima atau Perlu Perbaikan.',
            ]);
        }

        $cleanRevisionNote = $this->normalizeOptionalText($revisionNote);

        if ($status === SubmissionDocumentStatus::RevisionNeeded) {
            if ($cleanRevisionNote === null) {
                throw ValidationException::withMessages([
                    'revision_note' => 'Instruksi perbaikan dokumen wajib diisi.',
                ]);
            }

            if (mb_strlen($cleanRevisionNote) > 1000) {
                throw ValidationException::withMessages([
                    'revision_note' => 'Instruksi perbaikan dokumen maksimal 1.000 karakter.',
                ]);
            }
        }

        $updatedDocument = DB::transaction(function () use (
            $admin,
            $submission,
            $document,
            $status,
            $cleanRevisionNote,
        ): ServiceSubmissionDocument {
            $lockedSubmission = $this->lockActiveSubmissionForAdmin($submission->id);

            if ($lockedSubmission->status->isTerminal() || $lockedSubmission->status !== ServiceSubmissionStatus::UnderReview) {
                throw ValidationException::withMessages([
                    'status' => 'Dokumen hanya dapat diverifikasi ketika pengajuan berstatus Sedang Diperiksa.',
                ]);
            }

            $lockedDocument = ServiceSubmissionDocument::query()
                ->where('service_submission_id', $lockedSubmission->id)
                ->whereKey($document->id)
                ->lockForUpdate()
                ->first();

            if ($lockedDocument === null) {
                throw ValidationException::withMessages([
                    'document' => 'Dokumen yang dipilih bukan milik pengajuan ini.',
                ]);
            }

            $lockedDocument->verification_status = $status;
            $lockedDocument->revision_note = $status === SubmissionDocumentStatus::RevisionNeeded
                ? $cleanRevisionNote
                : null;
            $lockedDocument->verified_by = $admin->id;
            $lockedDocument->verified_at = now();
            $lockedDocument->save();

            return $lockedDocument;
        });

        return $updatedDocument->fresh(['verifier']) ?? $updatedDocument;
    }

    /**
     * Tetapkan keputusan review admin (`revision_requested`, `approved`, `rejected`, atau `completed`).
     */
    public function decideSubmission(
        User $admin,
        ServiceSubmission $submission,
        ServiceSubmissionStatus $targetStatus,
        ?string $publicNote = null,
        ?string $internalNotes = null,
    ): ServiceSubmission {
        if (! $admin->isAdmin()) {
            throw new AuthorizationException('Hanya akun admin yang dapat menetapkan keputusan pengajuan.');
        }

        if (! in_array($targetStatus, [
            ServiceSubmissionStatus::RevisionRequested,
            ServiceSubmissionStatus::Approved,
            ServiceSubmissionStatus::Rejected,
            ServiceSubmissionStatus::Completed,
        ], true)) {
            throw ValidationException::withMessages([
                'decision' => 'Keputusan tujuan tidak sah untuk proses review admin.',
            ]);
        }

        $cleanPublicNote = $this->normalizeOptionalText($publicNote);

        $updated = DB::transaction(function () use (
            $admin,
            $submission,
            $targetStatus,
            $cleanPublicNote,
            $internalNotes,
        ): ServiceSubmission {
            $lockedSubmission = $this->lockActiveSubmissionForAdmin($submission->id);
            $fromStatus = $lockedSubmission->status;

            if ($fromStatus->isTerminal() || ! $fromStatus->canTransitionTo($targetStatus)) {
                throw ValidationException::withMessages([
                    'status' => 'Perubahan status pengajuan tidak sesuai dengan alur workflow yang sah.',
                ]);
            }

            /** @var Collection<int, ServiceSubmissionDocument> $documents */
            $documents = ServiceSubmissionDocument::query()
                ->where('service_submission_id', $lockedSubmission->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $historyNote = $this->resolveDecisionHistoryNote(
                targetStatus: $targetStatus,
                cleanPublicNote: $cleanPublicNote,
                documents: $documents,
            );

            $lockedSubmission->status = $targetStatus;

            if ($targetStatus === ServiceSubmissionStatus::Completed) {
                $lockedSubmission->completed_at = now();

                if ($lockedSubmission->reviewed_by === null) {
                    $lockedSubmission->reviewed_by = $admin->id;
                }

                if ($lockedSubmission->reviewed_at === null) {
                    $lockedSubmission->reviewed_at = now();
                }
            } else {
                $lockedSubmission->reviewed_by = $admin->id;
                $lockedSubmission->reviewed_at = now();
            }

            if ($internalNotes !== null) {
                $lockedSubmission->admin_notes = $this->normalizeOptionalText($internalNotes);
            }

            $lockedSubmission->save();

            $this->recordHistory(
                submission: $lockedSubmission,
                fromStatus: $fromStatus,
                toStatus: $targetStatus,
                actor: $admin,
                actorRole: UserRole::Admin,
                note: $historyNote,
            );

            return $lockedSubmission;
        });

        return $updated->fresh(['applicant', 'reviewer', 'documents.verifier', 'histories.actor']) ?? $updated;
    }

    /**
     * Perbarui catatan internal petugas (`admin_notes`) tanpa mengubah status atau menulis history warga.
     */
    public function updateInternalNotes(
        User $admin,
        ServiceSubmission $submission,
        ?string $internalNotes = null,
    ): ServiceSubmission {
        if (! $admin->isAdmin()) {
            throw new AuthorizationException('Hanya akun admin yang dapat mengelola catatan internal pengajuan.');
        }

        $updated = DB::transaction(function () use ($submission, $internalNotes): ServiceSubmission {
            $lockedSubmission = $this->lockActiveSubmissionForAdmin($submission->id);
            $lockedSubmission->admin_notes = $this->normalizeOptionalText($internalNotes);
            $lockedSubmission->save();

            return $lockedSubmission;
        });

        return $updated->fresh(['applicant', 'reviewer', 'documents.verifier', 'histories.actor']) ?? $updated;
    }

    private function lockActiveSubmissionForAdmin(int $submissionId): ServiceSubmission
    {
        $lockedSubmission = ServiceSubmission::withTrashed()
            ->whereKey($submissionId)
            ->lockForUpdate()
            ->firstOrFail();

        if ($lockedSubmission->trashed()) {
            throw ValidationException::withMessages([
                'submission' => 'Pengajuan yang berada dalam arsip terhapus tidak dapat diproses sebelum dipulihkan.',
            ]);
        }

        return $lockedSubmission;
    }

    /**
     * @param  Collection<int, ServiceSubmissionDocument>  $documents
     */
    private function resolveDecisionHistoryNote(
        ServiceSubmissionStatus $targetStatus,
        ?string $cleanPublicNote,
        Collection $documents,
    ): string {
        if ($targetStatus === ServiceSubmissionStatus::RevisionRequested) {
            $revisionDocs = $documents
                ->filter(static fn (ServiceSubmissionDocument $doc): bool => $doc->verification_status === SubmissionDocumentStatus::RevisionNeeded)
                ->values();

            if ($revisionDocs->isEmpty() && $cleanPublicNote === null) {
                throw ValidationException::withMessages([
                    'public_note' => 'Sertakan pesan perbaikan untuk pemohon atau tandai minimal satu dokumen Perlu Perbaikan.',
                ]);
            }

            return $this->buildRevisionHistoryNote($cleanPublicNote, $revisionDocs);
        }

        if ($targetStatus === ServiceSubmissionStatus::Approved) {
            $hasUnverifiedOrRejectedDocs = $documents->contains(
                static fn (ServiceSubmissionDocument $doc): bool => $doc->verification_status !== SubmissionDocumentStatus::Accepted,
            );

            if ($hasUnverifiedOrRejectedDocs) {
                throw ValidationException::withMessages([
                    'status' => 'Seluruh dokumen terlampir harus berstatus Diterima sebelum pengajuan dapat disetujui.',
                ]);
            }

            return $cleanPublicNote ?? 'Pengajuan layanan telah diperiksa dan disetujui oleh petugas desa.';
        }

        if ($targetStatus === ServiceSubmissionStatus::Rejected) {
            if ($cleanPublicNote === null) {
                throw ValidationException::withMessages([
                    'public_note' => 'Alasan penolakan yang dapat dibaca warga wajib diisi.',
                ]);
            }

            return $cleanPublicNote;
        }

        return $cleanPublicNote ?? 'Pelayanan untuk pengajuan ini telah selesai dilaksanakan.';
    }

    /**
     * @param  Collection<int, ServiceSubmissionDocument>  $revisionDocs
     */
    private function buildRevisionHistoryNote(?string $cleanPublicNote, Collection $revisionDocs): string
    {
        $parts = [];

        if ($cleanPublicNote !== null) {
            $parts[] = $cleanPublicNote;
        } else {
            $parts[] = 'Mohon lengkapi atau perbaiki dokumen berikut sesuai catatan petugas.';
        }

        if ($revisionDocs->isNotEmpty()) {
            $lines = $revisionDocs->map(static function (ServiceSubmissionDocument $doc): string {
                $reason = is_string($doc->revision_note) && trim($doc->revision_note) !== ''
                    ? trim($doc->revision_note)
                    : 'Perlu diperbaiki atau diunggah ulang.';

                return "- {$doc->document_label}: {$reason}";
            })->all();

            $parts[] = "Dokumen yang perlu diperbaiki:\n".implode("\n", $lines);
        }

        return implode("\n\n", $parts);
    }

    private function recordHistory(
        ServiceSubmission $submission,
        ?ServiceSubmissionStatus $fromStatus,
        ServiceSubmissionStatus $toStatus,
        User $actor,
        UserRole $actorRole,
        string $note,
    ): void {
        $history = new ServiceSubmissionHistory;
        $history->service_submission_id = $submission->id;
        $history->from_status = $fromStatus;
        $history->to_status = $toStatus;
        $history->actor_id = $actor->id;
        $history->actor_role = $actorRole->value;
        $history->note = $note;
        $history->created_at = now();
        $history->save();
    }

    private function normalizeOptionalText(?string $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
