<?php

namespace App\Http\Requests\Admin;

use App\Concerns\VillageServiceValidationRules;
use App\Models\VillageService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateVillageServiceRequest extends FormRequest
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
        $routeService = $this->route('service');
        $serviceId = $routeService instanceof VillageService
            ? $routeService->id
            : (is_numeric($routeService) ? (int) $routeService : null);

        return $this->villageServiceRules($serviceId);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->villageServiceMessages();
    }
}
