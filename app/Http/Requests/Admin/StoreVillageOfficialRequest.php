<?php

namespace App\Http\Requests\Admin;

use App\Concerns\PortalProfileValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreVillageOfficialRequest extends FormRequest
{
    use PortalProfileValidationRules;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        $this->trimPortalInputs(
            requiredTrimFields: ['role_title', 'category'],
            nullableFields: ['name', 'scope'],
        );
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->officialRules(withRemovePhoto: false);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->officialMessages();
    }
}
