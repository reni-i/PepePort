<?php

namespace App\Http\Requests\Admin;

use App\Concerns\VillageServiceValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreVillageServiceRequest extends FormRequest
{
    use VillageServiceValidationRules;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        $this->prepareVillageServiceInputs();
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->villageServiceRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->villageServiceMessages();
    }
}
