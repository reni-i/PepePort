<?php

namespace App\Http\Requests\Admin;

use App\Concerns\RejectsTamperedSubmissionFields;
use App\Enums\ServiceSubmissionStatus;
use App\Models\ServiceSubmission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewServiceSubmissionDecisionRequest extends FormRequest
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
        foreach (['public_note', 'internal_notes'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $trimmed = trim($value);
                $this->merge([
                    $field => $trimmed === '' ? null : $trimmed,
                ]);
            }
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'decision' => [
                'required',
                'string',
                Rule::in([
                    ServiceSubmissionStatus::RevisionRequested->value,
                    ServiceSubmissionStatus::Approved->value,
                    ServiceSubmissionStatus::Rejected->value,
                    ServiceSubmissionStatus::Completed->value,
                ]),
            ],
            'public_note' => [
                Rule::requiredIf(
                    fn (): bool => $this->input('decision') === ServiceSubmissionStatus::Rejected->value,
                ),
                'nullable',
                'string',
                'max:2000',
            ],
            'internal_notes' => ['nullable', 'string', 'max:4000'],
            ...$this->prohibitedSubmissionAuditRules([
                'admin_notes',
                'verification_status',
                'revision_note',
            ]),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision.required' => 'Keputusan review wajib dipilih.',
            'decision.string' => 'Format keputusan review tidak valid.',
            'decision.in' => 'Keputusan review yang dipilih tidak valid.',
            'public_note.required' => 'Alasan penolakan untuk pemohon wajib diisi.',
            'public_note.string' => 'Pesan untuk pemohon harus berupa teks.',
            'public_note.max' => 'Pesan untuk pemohon maksimal 2.000 karakter.',
            'internal_notes.string' => 'Catatan internal admin harus berupa teks.',
            'internal_notes.max' => 'Catatan internal admin maksimal 4.000 karakter.',
            '*.prohibited' => 'Field :attribute tidak diizinkan diubah melalui endpoint ini.',
        ];
    }
}
