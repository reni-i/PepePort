<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ServiceSubmissionStatus;
use App\Enums\SubmissionDocumentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewServiceSubmissionDecisionRequest;
use App\Http\Requests\Admin\StartServiceSubmissionReviewRequest;
use App\Http\Requests\Admin\UpdateSubmissionInternalNotesRequest;
use App\Http\Requests\Admin\VerifySubmissionDocumentRequest;
use App\Models\ServiceSubmission;
use App\Models\ServiceSubmissionDocument;
use App\Models\ServiceSubmissionHistory;
use App\Models\User;
use App\Services\Media\PrivateSubmissionDocumentStorage;
use App\Services\ServiceSubmissionWorkflowService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        $search = trim($request->string('search')->toString());
        $statusFilter = trim($request->string('status')->toString());
        $archiveFilter = trim($request->string('archive')->toString());
        $rawDateFrom = trim($request->string('date_from')->toString());
        $rawDateTo = trim($request->string('date_to')->toString());

        $normalizedStatus = in_array($statusFilter, ServiceSubmissionStatus::values(), true)
            ? $statusFilter
            : 'all';
        $normalizedArchive = in_array($archiveFilter, ['active', 'trashed', 'all'], true)
            ? $archiveFilter
            : 'active';

        $dateFrom = $this->parseDateFilter($rawDateFrom);
        $dateTo = $this->parseDateFilter($rawDateTo);

        $query = match ($normalizedArchive) {
            'trashed' => ServiceSubmission::onlyTrashed(),
            'all' => ServiceSubmission::withTrashed(),
            default => ServiceSubmission::query(),
        };

        if ($search !== '') {
            $escapedSearch = $this->escapeLikePattern($search);
            $likeTerm = "%{$escapedSearch}%";

            $query->where(function (Builder $subQuery) use ($likeTerm): void {
                $subQuery->whereRaw("submission_number LIKE ? ESCAPE '!'", [$likeTerm])
                    ->orWhereRaw("applicant_name LIKE ? ESCAPE '!'", [$likeTerm])
                    ->orWhereRaw("service_title_snapshot LIKE ? ESCAPE '!'", [$likeTerm]);
            });
        }

        if ($normalizedStatus !== 'all') {
            $query->where('status', $normalizedStatus);
        }

        $appTimezone = (string) config('app.timezone', 'UTC');

        if ($dateFrom !== null) {
            $query->where('submitted_at', '>=', $dateFrom->startOfDay()->setTimezone($appTimezone));
        }

        if ($dateTo !== null) {
            $query->where('submitted_at', '<', $dateTo->addDay()->startOfDay()->setTimezone($appTimezone));
        }

        $paginator = $query
            ->with(['reviewer:id,name'])
            ->withCount('documents')
            ->select([
                'id',
                'submission_number',
                'service_title_snapshot',
                'service_category_snapshot',
                'applicant_name',
                'status',
                'reviewed_by',
                'submitted_at',
                'reviewed_at',
                'completed_at',
                'deleted_at',
            ])
            ->latest('submitted_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        if ($paginator->currentPage() > $paginator->lastPage()) {
            $redirectQuery = array_filter([
                'search' => $search !== '' ? $search : null,
                'status' => $normalizedStatus !== 'all' ? $normalizedStatus : null,
                'archive' => $normalizedArchive !== 'active' ? $normalizedArchive : null,
                'date_from' => $dateFrom?->format('Y-m-d'),
                'date_to' => $dateTo?->format('Y-m-d'),
                'page' => $paginator->lastPage() > 1 ? $paginator->lastPage() : null,
            ], static fn (mixed $value): bool => $value !== null);

            return to_route('admin.submissions.index', $redirectQuery);
        }

        $submissions = $paginator->through(static fn (ServiceSubmission $item): array => [
            'id' => $item->id,
            'submission_number' => $item->submission_number,
            'service_title_snapshot' => $item->service_title_snapshot,
            'service_category_snapshot' => $item->service_category_snapshot,
            'applicant_name' => $item->applicant_name,
            'status' => $item->status->value,
            'status_label' => $item->status->label(),
            'documents_count' => (int) ($item->documents_count ?? 0),
            'reviewer' => $item->reviewer !== null
                ? [
                    'id' => $item->reviewer->id,
                    'name' => $item->reviewer->name,
                ]
                : null,
            'submitted_at' => $item->submitted_at->toISOString(),
            'reviewed_at' => $item->reviewed_at?->toISOString(),
            'completed_at' => $item->completed_at?->toISOString(),
            'deleted_at' => $item->deleted_at?->toISOString(),
        ]);

        return Inertia::render('admin/submissions/index', [
            'submissions' => $submissions,
            'filters' => [
                'search' => $search,
                'status' => $normalizedStatus,
                'archive' => $normalizedArchive,
                'date_from' => $dateFrom?->format('Y-m-d') ?? '',
                'date_to' => $dateTo?->format('Y-m-d') ?? '',
            ],
            'statusOptions' => array_map(
                static fn (ServiceSubmissionStatus $status): array => [
                    'value' => $status->value,
                    'label' => $status->label(),
                ],
                ServiceSubmissionStatus::cases(),
            ),
            'archiveOptions' => [
                ['value' => 'active', 'label' => 'Aktif'],
                ['value' => 'trashed', 'label' => 'Arsip Terhapus'],
                ['value' => 'all', 'label' => 'Semua'],
            ],
        ]);
    }

    public function show(ServiceSubmission $submission): Response
    {
        Gate::authorize('view', $submission);

        $submission->loadMissing([
            'applicant:id,name,email',
            'reviewer:id,name',
            'documents.verifier:id,name',
            'histories.actor:id,name',
        ]);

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
            'verified_at' => $doc->verified_at?->toISOString(),
            'verifier' => $doc->verifier !== null
                ? [
                    'id' => $doc->verifier->id,
                    'name' => $doc->verifier->name,
                ]
                : null,
            'download_url' => route('admin.submissions.documents.download', [$submission, $doc], absolute: false),
        ])->values()->all();

        $histories = $submission->histories->map(static fn (ServiceSubmissionHistory $history): array => [
            'id' => $history->id,
            'from_status' => $history->from_status?->value,
            'from_status_label' => $history->from_status?->label(),
            'to_status' => $history->to_status->value,
            'to_status_label' => $history->to_status->label(),
            'actor_role' => $history->actor_role,
            'actor_name' => $history->actor?->name,
            'note' => $history->note,
            'created_at' => $history->created_at->toISOString(),
        ])->values()->all();

        $allowedTransitions = array_map(
            static fn (ServiceSubmissionStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ],
            $submission->status->allowedTransitions(),
        );

        return Inertia::render('admin/submissions/show', [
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
                'applicant' => $submission->applicant !== null
                    ? [
                        'id' => $submission->applicant->id,
                        'name' => $submission->applicant->name,
                        'email' => $submission->applicant->email,
                    ]
                    : null,
                'status' => $submission->status->value,
                'status_label' => $submission->status->label(),
                'is_terminal' => $submission->status->isTerminal(),
                'allowed_transitions' => $allowedTransitions,
                'admin_notes' => $submission->admin_notes,
                'reviewer' => $submission->reviewer !== null
                    ? [
                        'id' => $submission->reviewer->id,
                        'name' => $submission->reviewer->name,
                    ]
                    : null,
                'submitted_at' => $submission->submitted_at->toISOString(),
                'reviewed_at' => $submission->reviewed_at?->toISOString(),
                'completed_at' => $submission->completed_at?->toISOString(),
                'created_at' => $submission->created_at?->toISOString(),
                'updated_at' => $submission->updated_at?->toISOString(),
            ],
            'documents' => $documents,
            'histories' => $histories,
            'documentStatusOptions' => [
                [
                    'value' => SubmissionDocumentStatus::Accepted->value,
                    'label' => SubmissionDocumentStatus::Accepted->label(),
                ],
                [
                    'value' => SubmissionDocumentStatus::RevisionNeeded->value,
                    'label' => SubmissionDocumentStatus::RevisionNeeded->label(),
                ],
            ],
        ]);
    }

    public function startReview(
        StartServiceSubmissionReviewRequest $request,
        ServiceSubmission $submission,
        ServiceSubmissionWorkflowService $workflowService,
    ): RedirectResponse {
        Gate::authorize('review', $submission);

        $admin = $request->user();

        if (! $admin instanceof User) {
            abort(403);
        }

        /** @var array{public_note?: string|null} $validated */
        $validated = $request->validated();

        $workflowService->startReview(
            admin: $admin,
            submission: $submission,
            publicNote: $validated['public_note'] ?? null,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Pemeriksaan pengajuan dimulai.',
        ]);

        return to_route('admin.submissions.show', $submission);
    }

    public function verifyDocument(
        VerifySubmissionDocumentRequest $request,
        ServiceSubmission $submission,
        ServiceSubmissionDocument $document,
        ServiceSubmissionWorkflowService $workflowService,
    ): RedirectResponse {
        Gate::authorize('review', $submission);
        Gate::authorize('viewDocument', [$submission, $document]);

        $admin = $request->user();

        if (! $admin instanceof User) {
            abort(403);
        }

        /** @var array{verification_status: string, revision_note?: string|null} $validated */
        $validated = $request->validated();
        $status = SubmissionDocumentStatus::from($validated['verification_status']);

        $workflowService->verifyDocument(
            admin: $admin,
            submission: $submission,
            document: $document,
            status: $status,
            revisionNote: $validated['revision_note'] ?? null,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $status === SubmissionDocumentStatus::Accepted
                ? 'Dokumen ditandai diterima.'
                : 'Dokumen ditandai perlu perbaikan.',
        ]);

        return to_route('admin.submissions.show', $submission);
    }

    public function decide(
        ReviewServiceSubmissionDecisionRequest $request,
        ServiceSubmission $submission,
        ServiceSubmissionWorkflowService $workflowService,
    ): RedirectResponse {
        Gate::authorize('review', $submission);

        $admin = $request->user();

        if (! $admin instanceof User) {
            abort(403);
        }

        /** @var array{decision: string, public_note?: string|null, internal_notes?: string|null} $validated */
        $validated = $request->validated();
        $targetStatus = ServiceSubmissionStatus::from($validated['decision']);
        $internalNotes = $request->exists('internal_notes')
            ? ($validated['internal_notes'] ?? '')
            : null;

        $workflowService->decideSubmission(
            admin: $admin,
            submission: $submission,
            targetStatus: $targetStatus,
            publicNote: $validated['public_note'] ?? null,
            internalNotes: $internalNotes,
        );

        $toastMessage = match ($targetStatus) {
            ServiceSubmissionStatus::RevisionRequested => 'Permintaan perbaikan telah dikirim ke pemohon.',
            ServiceSubmissionStatus::Approved => 'Pengajuan layanan disetujui.',
            ServiceSubmissionStatus::Rejected => 'Pengajuan layanan ditolak.',
            ServiceSubmissionStatus::Completed => 'Pengajuan layanan ditandai selesai.',
            default => 'Status pengajuan diperbarui.',
        };

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $toastMessage,
        ]);

        return to_route('admin.submissions.show', $submission);
    }

    public function updateNotes(
        UpdateSubmissionInternalNotesRequest $request,
        ServiceSubmission $submission,
        ServiceSubmissionWorkflowService $workflowService,
    ): RedirectResponse {
        Gate::authorize('review', $submission);

        $admin = $request->user();

        if (! $admin instanceof User) {
            abort(403);
        }

        /** @var array{admin_notes?: string|null} $validated */
        $validated = $request->validated();

        $workflowService->updateInternalNotes(
            admin: $admin,
            submission: $submission,
            internalNotes: $validated['admin_notes'] ?? null,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Catatan internal admin berhasil diperbarui.',
        ]);

        return to_route('admin.submissions.show', $submission);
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

    public function destroy(ServiceSubmission $submission): RedirectResponse
    {
        Gate::authorize('delete', $submission);

        $submission->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Pengajuan layanan dipindahkan ke arsip terhapus.',
        ]);

        return to_route('admin.submissions.index');
    }

    public function restore(ServiceSubmission $submission): RedirectResponse
    {
        Gate::authorize('restore', $submission);

        if ($submission->trashed()) {
            $submission->restore();
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Pengajuan layanan berhasil dipulihkan dari arsip.',
        ]);

        return redirect()->back(fallback: route('admin.submissions.index'));
    }

    private function parseDateFilter(string $value): ?CarbonImmutable
    {
        if ($value === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $value, 'Asia/Jakarta');

        return $parsed instanceof CarbonImmutable && $parsed->format('Y-m-d') === $value
            ? $parsed
            : null;
    }

    private function escapeLikePattern(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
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
