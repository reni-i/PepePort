<?php

namespace App\Concerns;

trait RejectsTamperedSubmissionFields
{
    /**
     * Daftar field pengajuan/dokumen/audit yang dilarang dimanipulasi dari request admin.
     *
     * @param  list<string>  $extraFields
     * @return array<string, list<string>>
     */
    protected function prohibitedSubmissionAuditRules(array $extraFields = []): array
    {
        $baseFields = [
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
            'submitted_at',
            'reviewed_by',
            'reviewed_at',
            'completed_at',
            'verified_by',
            'verified_at',
            'disk',
            'file_path',
            'original_name',
            'mime_type',
            'file_size',
            'service_submission_id',
            'actor_id',
            'actor_role',
            'status',
        ];

        $rules = [];

        foreach (array_unique([...$baseFields, ...$extraFields]) as $field) {
            $rules[$field] = ['prohibited'];
        }

        return $rules;
    }
}
