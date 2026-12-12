<?php

namespace App\Http\Requests\Admin;

use App\Concerns\RejectsTamperedSubmissionFields;
use App\Models\ServiceSubmission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSubmissionInternalNotesRequest extends FormRequest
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
        $notes = $this->input('admin_notes');

        if (is_string($notes)) {
            $trimmed = trim($notes);
            $this->merge([
                'admin_notes' => $trimmed === '' ? null : $trimmed,
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'admin_notes' => ['nullable', 'string', 'max:4000'],
            ...$this->prohibitedSubmissionAuditRules([
                'decision',
                'public_note',
                'internal_notes',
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
            'admin_notes.string' => 'Catatan internal admin harus berupa teks.',
            'admin_notes.max' => 'Catatan internal admin maksimal 4.000 karakter.',
            '*.prohibited' => 'Field :attribute tidak diizinkan diubah melalui endpoint ini.',
        ];
    }
}
