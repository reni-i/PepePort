<?php

namespace App\Http\Controllers\Resident;

use App\Enums\ServiceSubmissionStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Resident\ResubmitServiceSubmissionRequest;
use App\Http\Requests\Resident\StoreServiceSubmissionRequest;
use App\Models\ServiceSubmission;
use App\Models\ServiceSubmissionDocument;
use App\Models\ServiceSubmissionHistory;
use App\Models\User;
use App\Models\VillageService;
use App\Services\Media\PrivateSubmissionDocumentStorage;
use App\Services\ServiceSubmissionWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ServiceSubmissionController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        Gate::authorize('viewAny', ServiceSubmission::class);

        $user = $request->user();

        if (! $user instanceof User || ! $user->isWarga()) {
            abort(403);
        }

        $statusFilter = trim($request->string('status')->toString());
        $normalizedStatus = in_array($statusFilter, ServiceSubmissionStatus::values(), true)
            ? $statusFilter
            : 'all';

        $query = ServiceSubmission::query()
            ->where('user_id', $user->id)
            ->withCount('documents');

        if ($normalizedStatus !== 'all') {
            $query->where('status', $normalizedStatus);
        }

        $paginator = $query
            ->select([
                'id',
                'submission_number',
                'user_id',
                'service_title_snapshot',
                'service_slug_snapshot',
                'service_category_snapshot',
                'status',
                'submitted_at',
                'reviewed_at',
                'completed_at',
            ])
            ->latest('submitted_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        if ($paginator->currentPage() > $paginator->lastPage()) {
            $redirectQuery = array_filter([
                'status' => $normalizedStatus !== 'all' ? $normalizedStatus : null,
                'page' => $paginator->lastPage() > 1 ? $paginator->lastPage() : null,
            ], static fn (mixed $value): bool => $value !== null);

            return to_route('resident.submissions.index', $redirectQuery);
        }

        $submissions = $paginator->through(static fn (ServiceSubmission $item): array => [
            'id' => $item->id,
            'submission_number' => $item->submission_number,
            'service_title_snapshot' => $item->service_title_snapshot,
            'service_slug_snapshot' => $item->service_slug_snapshot,
            'service_category_snapshot' => $item->service_category_snapshot,
            'status' => $item->status->value,
            'status_label' => $item->status->label(),
            'documents_count' => (int) ($item->documents_count ?? 0),
            'submitted_at' => $item->submitted_at->toISOString(),
            'reviewed_at' => $item->reviewed_at?->toISOString(),
            'completed_at' => $item->completed_at?->toISOString(),
        ]);

        return Inertia::render('resident/submissions/index', [
            'submissions' => $submissions,
            'filters' => [
                'status' => $normalizedStatus,
            ],
            'statusOptions' => array_map(
                static fn (ServiceSubmissionStatus $status): array => [
                    'value' => $status->value,
                    'label' => $status->label(),
                ],
                ServiceSubmissionStatus::cases(),
            ),
        ]);
    }

    public function create(Request $request, VillageService $service): Response
    {
        Gate::authorize('create', ServiceSubmission::class);

        if (! $service->is_active || ! $service->is_verified) {
            abort(404);
        }

        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        return Inertia::render('resident/submissions/create', [
            'service' => [
                'id' => $service->id,
                'slug' => $service->slug,
                'title' => $service->title,
                'category' => $service->category,
                'short_description' => $service->short_description,
                'requirements' => $service->requirements,
                'procedures' => $service->procedures,
                'estimated_duration' => $service->estimated_duration,
                'fee_information' => $service->fee_information,
                'additional_info' => $service->additional_info,
            ],
            'applicantDefaults' => [
                'applicant_name' => $user->name,
            ],
            'uploadLimits' => [
                'max_documents' => PrivateSubmissionDocumentStorage::MAX_DOCUMENTS_PER_SUBMISSION,
                'max_file_size_kb' => PrivateSubmissionDocumentStorage::MAX_FILE_SIZE_KB,
                'allowed_extensions' => PrivateSubmissionDocumentStorage::ALLOWED_EXTENSIONS,
            ],
        ]);
    }

    public function store(
        StoreServiceSubmissionRequest $request,
        ServiceSubmissionWorkflowService $workflowService,
    ): RedirectResponse {
        Gate::authorize('create', ServiceSubmission::class);

        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        /** @var array{
         *     village_service_id: int|string,
         *     applicant_name: string,
         *     applicant_phone: string,
         *     applicant_address: string,
         *     purpose_notes?: string|null,
         *     form_payload?: array<string, mixed>|null,
         * } $validated
         */
        $validated = $request->validated();

        $service = VillageService::query()
            ->whereKey((int) $validated['village_service_id'])
            ->where('is_active', true)
            ->where('is_verified', true)
            ->first();

        if ($service === null) {
            abort(404);
        }

        $documents = $this->extractUploadedDocuments($request);

        $submission = $workflowService->createSubmission(
            applicant: $user,
            service: $service,
            data: [
                'applicant_name' => $validated['applicant_name'],
                'applicant_phone' => $validated['applicant_phone'],
                'applicant_address' => $validated['applicant_address'],
                'purpose_notes' => $validated['purpose_notes'] ?? null,
                'form_payload' => $validated['form_payload'] ?? [],
            ],
            documents: $documents,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Pengajuan layanan berhasil dikirim.',
        ]);

        return to_route('resident.submissions.show', $submission);
    }

    public function show(ServiceSubmission $submission): Response
    {
        Gate::authorize('view', $submission);

        $submission->loadMissing(['documents', 'histories']);

        $documents = $submission->documents->map(static fn (ServiceSubmissionDocument $doc): array => [
            'id' => $doc->id,
            'document_label' => $doc->document_label,
            'requirement_key' => $doc->requirement_key,
            'original_name' => $doc->original_name,
            'mime_type' => $doc->mime_type,
            'file_size' => (int) $doc->file_size,
            'verification_status' => $doc->verification_status->value,
            'verification_status_label' => $doc->verification_status->label(),
            'revision_note' => $doc->revision_note,
            'created_at' => $doc->created_at?->toISOString(),
            'download_url' => route('resident.submissions.documents.download', [$submission, $doc], absolute: false),
        ])->values()->all();

        $histories = $submission->histories->map(static function (ServiceSubmissionHistory $history): array {
            $actorLabel = match ($history->actor_role) {
                UserRole::Warga->value => 'Pemohon',
                UserRole::Admin->value => 'Petugas Desa',
                default => 'Sistem',
            };

            return [
                'id' => $history->id,
                'from_status' => $history->from_status?->value,
                'from_status_label' => $history->from_status?->label(),
                'to_status' => $history->to_status->value,
                'to_status_label' => $history->to_status->label(),
                'actor_role' => $history->actor_role,
                'actor_label' => $actorLabel,
                'note' => $history->note,
                'created_at' => $history->created_at->toISOString(),
            ];
        })->values()->all();

        return Inertia::render('resident/submissions/show', [
            'submission' => [
                'id' => $submission->id,
                'submission_number' => $submission->submission_number,
                'service_title_snapshot' => $submission->service_title_snapshot,
                'service_slug_snapshot' => $submission->service_slug_snapshot,
                'service_category_snapshot' => $submission->service_category_snapshot,
                'service_requirements_snapshot' => $submission->service_requirements_snapshot,
                'service_procedures_snapshot' => $submission->service_procedures_snapshot,
                'applicant_name' => $submission->applicant_name,
                'applicant_phone' => $submission->applicant_phone,
                'applicant_address' => $submission->applicant_address,
                'purpose_notes' => $submission->purpose_notes,
                'form_payload' => $submission->form_payload,
                'status' => $submission->status->value,
                'status_label' => $submission->status->label(),
                'can_resubmit' => $submission->status === ServiceSubmissionStatus::RevisionRequested,
                'submitted_at' => $submission->submitted_at->toISOString(),
                'reviewed_at' => $submission->reviewed_at?->toISOString(),
                'completed_at' => $submission->completed_at?->toISOString(),
            ],
            'documents' => $documents,
            'histories' => $histories,
        ]);
    }

    public function resubmit(
        ResubmitServiceSubmissionRequest $request,
        ServiceSubmission $submission,
        ServiceSubmissionWorkflowService $workflowService,
    ): RedirectResponse {
        Gate::authorize('resubmit', $submission);

        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        /** @var array{
         *     applicant_name: string,
         *     applicant_phone: string,
         *     applicant_address: string,
         *     purpose_notes?: string|null,
         *     form_payload?: array<string, mixed>|null,
         * } $validated
         */
        $validated = $request->validated();

        $replacements = $this->extractReplacementDocuments($request);
        $newDocuments = $this->extractUploadedDocuments($request);

        $workflowService->resubmitSubmission(
            applicant: $user,
            submission: $submission,
            data: [
                'applicant_name' => $validated['applicant_name'],
                'applicant_phone' => $validated['applicant_phone'],
                'applicant_address' => $validated['applicant_address'],
                'purpose_notes' => $validated['purpose_notes'] ?? null,
                'form_payload' => $validated['form_payload'] ?? $submission->form_payload,
            ],
            replacements: $replacements,
            newDocuments: $newDocuments,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Perbaikan pengajuan berhasil dikirim ulang.',
        ]);

        return to_route('resident.submissions.show', $submission);
    }

    public function downloadDocument(
        ServiceSubmission $submission,
        ServiceSubmissionDocument $document,
        PrivateSubmissionDocumentStorage $documentStorage,
    ): BinaryFileResponse {
        Gate::authorize('viewDocument', [$submission, $document]);

        if ($document->disk !== PrivateSubmissionDocumentStorage::DISK) {
            abort(404);
        }

        if (! $documentStorage->exists($document->file_path)) {
            abort(404);
        }

        try {
            $fullPath = $documentStorage->path($document->file_path);
        } catch (InvalidArgumentException) {
            abort(404);
        }

        $safeFilename = $this->sanitizeDownloadFilename($document->original_name);

        $response = response()->download($fullPath, $safeFilename, [
            'Content-Type' => $document->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store', true);

        return $response;
    }

    /**
     * @return list<array{
     *     file: UploadedFile,
     *     document_label: string,
     *     requirement_key: string|null,
     * }>
     */
    private function extractUploadedDocuments(Request $request): array
    {
        $rawDocuments = $request->input('documents', []);

        if (! is_array($rawDocuments)) {
            return [];
        }

        $documents = [];

        foreach ($rawDocuments as $index => $meta) {
            if (! is_array($meta)) {
                continue;
            }

            $file = $request->file("documents.{$index}.file");

            if (! $file instanceof UploadedFile) {
                continue;
            }

            $label = is_string($meta['document_label'] ?? null) ? trim($meta['document_label']) : '';
            $reqKey = is_string($meta['requirement_key'] ?? null) && trim($meta['requirement_key']) !== ''
                ? trim($meta['requirement_key'])
                : null;

            $documents[] = [
                'file' => $file,
                'document_label' => $label !== '' ? $label : 'Dokumen Persyaratan',
                'requirement_key' => $reqKey,
            ];
        }

        return $documents;
    }

    /**
     * @return list<array{
     *     document_id: int,
     *     file: UploadedFile,
     *     document_label: string|null,
     * }>
     */
    private function extractReplacementDocuments(Request $request): array
    {
        $rawReplacements = $request->input('replace_documents', []);

        if (! is_array($rawReplacements)) {
            return [];
        }

        $replacements = [];

        foreach ($rawReplacements as $index => $meta) {
            if (! is_array($meta) || ! is_numeric($meta['document_id'] ?? null)) {
                continue;
            }

            $file = $request->file("replace_documents.{$index}.file");

            if (! $file instanceof UploadedFile) {
                continue;
            }

            $label = is_string($meta['document_label'] ?? null) && trim($meta['document_label']) !== ''
                ? trim($meta['document_label'])
                : null;

            $replacements[] = [
                'document_id' => (int) $meta['document_id'],
                'file' => $file,
                'document_label' => $label,
            ];
        }

        return $replacements;
    }

    private function sanitizeDownloadFilename(string $name): string
    {
        $base = basename(str_replace('\\', '/', $name));
        $cleaned = preg_replace('/[\x00-\x1F\x7F"\\\\\/]+/u', '-', trim($base));

        if (! is_string($cleaned) || $cleaned === '' || $cleaned === '.' || $cleaned === '..') {
            return 'dokumen-pengajuan';
        }

        return mb_substr($cleaned, 0, 200);
    }
}
