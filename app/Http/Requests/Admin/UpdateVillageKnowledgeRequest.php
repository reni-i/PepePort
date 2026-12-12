<?php

namespace App\Http\Requests\Admin;

use App\Concerns\VillageKnowledgeValidationRules;
use App\Models\VillageKnowledge;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateVillageKnowledgeRequest extends FormRequest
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
        $routeKnowledge = $this->route('knowledge');
        $knowledgeId = $routeKnowledge instanceof VillageKnowledge
            ? $routeKnowledge->id
            : (is_numeric($routeKnowledge) ? (int) $routeKnowledge : null);

        return $this->villageKnowledgeRules($knowledgeId);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->villageKnowledgeMessages();
    }
}
