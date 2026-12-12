<?php

namespace App\Http\Requests\Admin;

use App\Concerns\UmkmValidationRules;
use App\Enums\UmkmVerificationStatus;
use App\Models\Umkm;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateUmkmStatusRequest extends FormRequest
{
    use UmkmValidationRules;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        $note = $this->input('confirmation_note');

        if (is_string($note)) {
            $trimmed = trim($note);
            $this->merge(['confirmation_note' => $trimmed === '' ? null : $trimmed]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'verification_status' => ['required', 'string', Rule::enum(UmkmVerificationStatus::class)],
            'confirmation_note' => ['nullable', 'string', 'max:2000'],
            'activate' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'verification_status.required' => 'Status verifikasi wajib dipilih.',
            'verification_status.enum' => 'Status verifikasi yang dipilih tidak valid.',
            'confirmation_note.max' => 'Catatan konfirmasi maksimal 2000 karakter.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->input('verification_status') !== UmkmVerificationStatus::Verified->value) {
                return;
            }

            $routeUmkm = $this->route('umkm');

            if (! $routeUmkm instanceof Umkm) {
                return;
            }

            $note = $this->has('confirmation_note')
                ? (is_string($this->input('confirmation_note')) ? $this->input('confirmation_note') : null)
                : $routeUmkm->confirmation_note;

            $this->validateVerificationEligibility(
                validator: $validator,
                villageAreaVerified: (bool) $routeUmkm->village_area_verified,
                address: $routeUmkm->address,
                shortDescription: $routeUmkm->short_description,
                description: $routeUmkm->description,
                discoverySource: $routeUmkm->discovery_source,
                sourceUrl: $routeUmkm->source_url,
                confirmationNote: $note ?? $routeUmkm->confirmation_note,
            );
        });
    }
}
