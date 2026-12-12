<?php

namespace App\Http\Requests\Admin;

use App\Concerns\UmkmValidationRules;
use App\Enums\UmkmVerificationStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreUmkmRequest extends FormRequest
{
    use UmkmValidationRules;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        $this->prepareUmkmInputs();
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->umkmRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->umkmMessages();
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->input('verification_status') !== UmkmVerificationStatus::Verified->value) {
                return;
            }

            $this->validateVerificationEligibility(
                validator: $validator,
                villageAreaVerified: $this->boolean('village_area_verified'),
                address: is_string($this->input('address')) ? $this->input('address') : null,
                shortDescription: is_string($this->input('short_description')) ? $this->input('short_description') : null,
                description: is_string($this->input('description')) ? $this->input('description') : null,
                discoverySource: is_string($this->input('discovery_source')) ? $this->input('discovery_source') : null,
                sourceUrl: is_string($this->input('source_url')) ? $this->input('source_url') : null,
                confirmationNote: is_string($this->input('confirmation_note')) ? $this->input('confirmation_note') : null,
            );
        });
    }
}
