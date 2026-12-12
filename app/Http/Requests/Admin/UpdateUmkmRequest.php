<?php

namespace App\Http\Requests\Admin;

use App\Concerns\UmkmValidationRules;
use App\Enums\UmkmVerificationStatus;
use App\Models\Umkm;
use App\Services\Media\PublicImageStorage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateUmkmRequest extends FormRequest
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
        $routeUmkm = $this->route('umkm');
        $umkmId = $routeUmkm instanceof Umkm
            ? $routeUmkm->id
            : (is_numeric($routeUmkm) ? (int) $routeUmkm : null);

        return [
            ...$this->umkmRules($umkmId),
            'remove_image' => PublicImageStorage::removeFlagRules(),
        ];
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
            $routeUmkm = $this->route('umkm');
            $existing = $routeUmkm instanceof Umkm ? $routeUmkm : null;
            $targetStatus = $this->input('verification_status', $existing?->verification_status->value);

            if ($targetStatus !== UmkmVerificationStatus::Verified->value) {
                return;
            }

            $villageAreaVerified = $this->has('village_area_verified')
                ? $this->boolean('village_area_verified')
                : ($existing !== null && (bool) $existing->village_area_verified);

            $address = $this->has('address')
                ? (is_string($this->input('address')) ? $this->input('address') : null)
                : $existing?->address;

            $shortDescription = $this->has('short_description')
                ? (is_string($this->input('short_description')) ? $this->input('short_description') : null)
                : $existing?->short_description;

            $description = $this->has('description')
                ? (is_string($this->input('description')) ? $this->input('description') : null)
                : $existing?->description;

            $discoverySource = $this->has('discovery_source')
                ? (is_string($this->input('discovery_source')) ? $this->input('discovery_source') : null)
                : $existing?->discovery_source;

            $sourceUrl = $this->has('source_url')
                ? (is_string($this->input('source_url')) ? $this->input('source_url') : null)
                : $existing?->source_url;

            $confirmationNote = $this->has('confirmation_note')
                ? (is_string($this->input('confirmation_note')) ? $this->input('confirmation_note') : null)
                : $existing?->confirmation_note;

            $this->validateVerificationEligibility(
                validator: $validator,
                villageAreaVerified: $villageAreaVerified,
                address: $address,
                shortDescription: $shortDescription,
                description: $description,
                discoverySource: $discoverySource,
                sourceUrl: $sourceUrl,
                confirmationNote: $confirmationNote,
            );
        });
    }
}
