<?php

namespace App\Http\Requests\Admin;

use App\Concerns\VillageKnowledgeValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreVillageKnowledgeRequest extends FormRequest
{
    use VillageKnowledgeValidationRules;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        $this->prepareVillageKnowledgeInputs();
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->villageKnowledgeRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->villageKnowledgeMessages();
    }
}
