<?php

namespace App\Policies;

use App\Enums\ServiceSubmissionStatus;
use App\Models\ServiceSubmission;
use App\Models\ServiceSubmissionDocument;
use App\Models\User;

class ServiceSubmissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isWarga();
    }

    public function view(User $user, ServiceSubmission $submission): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isWarga() && $submission->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isWarga();
    }

    public function resubmit(User $user, ServiceSubmission $submission): bool
    {
        return $user->isWarga()
            && $submission->user_id === $user->id
            && $submission->status === ServiceSubmissionStatus::RevisionRequested;
    }

    public function review(User $user, ServiceSubmission $submission): bool
    {
        return $user->isAdmin();
    }

    public function viewDocument(User $user, ServiceSubmission $submission, ServiceSubmissionDocument $document): bool
    {
        if ($document->service_submission_id !== $submission->id) {
            return false;
        }

        return $this->view($user, $submission);
    }

    public function delete(User $user, ServiceSubmission $submission): bool
    {
        return $user->isAdmin();
    }

    public function restore(User $user, ServiceSubmission $submission): bool
    {
        return $user->isAdmin();
    }

    public function forceDelete(User $user, ServiceSubmission $submission): bool
    {
        return false;
    }
}
