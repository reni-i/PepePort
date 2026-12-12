<?php

namespace App\Http\Requests\Admin;

use App\Concerns\RejectsTamperedSubmissionFields;
use App\Models\ServiceSubmission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StartServiceSubmissionReviewRequest extends FormRequest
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
        $publicNote = $this->input('public_note');

        if (is_string($publicNote)) {
            $trimmed = trim($publicNote);
            $this->merge([
                'public_note' => $trimmed === '' ? null : $trimmed,
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'public_note' => ['nullable', 'string', 'max:2000'],
            ...$this->prohibitedSubmissionAuditRules([
                'admin_notes',
                'internal_notes',
                'decision',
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
            'public_note.string' => 'Pesan untuk pemohon harus berupa teks.',
            'public_note.max' => 'Pesan untuk pemohon maksimal 2.000 karakter.',
            '*.prohibited' => 'Field :attribute tidak diizinkan diubah melalui endpoint ini.',
        ];
    }
}
