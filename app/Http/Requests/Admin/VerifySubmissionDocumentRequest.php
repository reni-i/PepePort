<?php

namespace App\Http\Requests\Admin;

use App\Concerns\RejectsTamperedSubmissionFields;
use App\Enums\SubmissionDocumentStatus;
use App\Models\ServiceSubmission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifySubmissionDocumentRequest extends FormRequest
{
    use RejectsTamperedSubmissionFields;

    public function authorize(): bool
    {
        $user = $this->user();
        $submission = $this->route('submission');

        if ($user === null || ! $user->isAdmin()) {
            return false;
        }

        if ($submission instanceof ServiceSubmission) {
            return $user->can('review', $submission);
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        $revisionNote = $this->input('revision_note');

        if (is_string($revisionNote)) {
            $trimmed = trim($revisionNote);
            $this->merge([
                'revision_note' => $trimmed === '' ? null : $trimmed,
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'verification_status' => [
                'required',
                'string',
                Rule::in([
                    SubmissionDocumentStatus::Accepted->value,
                    SubmissionDocumentStatus::RevisionNeeded->value,
                ]),
            ],
            'revision_note' => [
                Rule::requiredIf(
                    fn (): bool => $this->input('verification_status') === SubmissionDocumentStatus::RevisionNeeded->value,
                ),
                'nullable',
                'string',
                'max:1000',
            ],
            ...$this->prohibitedSubmissionAuditRules([
                'admin_notes',
                'internal_notes',
                'decision',
                'public_note',
            ]),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'verification_status.required' => 'Status verifikasi dokumen wajib dipilih.',
            'verification_status.string' => 'Status verifikasi dokumen tidak valid.',
            'verification_status.in' => 'Status verifikasi dokumen hanya mendukung Diterima atau Perlu Perbaikan.',
            'revision_note.required' => 'Instruksi perbaikan dokumen wajib diisi ketika dokumen ditandai Perlu Perbaikan.',
            'revision_note.string' => 'Instruksi perbaikan dokumen harus berupa teks.',
            'revision_note.max' => 'Instruksi perbaikan dokumen maksimal 1.000 karakter.',
            '*.prohibited' => 'Field :attribute tidak diizinkan diubah melalui endpoint ini.',
        ];
    }
}
