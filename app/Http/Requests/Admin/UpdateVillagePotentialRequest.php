<?php

namespace App\Http\Requests\Admin;

use App\Concerns\PortalProfileValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateVillagePotentialRequest extends FormRequest
{
    use PortalProfileValidationRules;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        $this->trimPortalInputs(
            requiredTrimFields: ['title', 'tag', 'description'],
            nullableFields: [
                'link_url',
                'link_label',
                'data_year',
                'publication_year',
                'source_name',
                'source_type',
                'source_url',
                'activity_status',
                'confirmation_note',
            ],
        );
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->potentialRules(withRemoveImage: true);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->potentialMessages();
    }
}
