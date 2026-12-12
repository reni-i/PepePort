<?php

namespace App\Http\Requests\Resident;

use App\Services\Media\PrivateSubmissionDocumentStorage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreServiceSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isWarga() === true;
    }

    protected function prepareForValidation(): void
    {
        $updates = [];

        foreach (['applicant_name', 'applicant_phone', 'applicant_address', 'purpose_notes'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $trimmed = trim($value);
                $updates[$field] = ($field === 'purpose_notes' && $trimmed === '') ? null : $trimmed;
            }
        }

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'village_service_id' => [
                'required',
                'integer',
                Rule::exists('village_services', 'id')
                    ->whereNull('deleted_at')
                    ->where('is_active', true)
                    ->where('is_verified', true),
            ],
            'applicant_name' => ['required', 'string', 'max:150'],
            'applicant_phone' => ['required', 'string', 'max:30'],
            'applicant_address' => ['required', 'string', 'max:1000'],
            'purpose_notes' => ['nullable', 'string', 'max:2000'],
            'form_payload' => ['nullable', 'array', 'max:50'],
            'documents' => [
                'nullable',
                'array',
                'max:'.PrivateSubmissionDocumentStorage::MAX_DOCUMENTS_PER_SUBMISSION,
            ],
            'documents.*.document_label' => ['required', 'string', 'max:200'],
            'documents.*.requirement_key' => ['nullable', 'string', 'max:100'],
            'documents.*.file' => PrivateSubmissionDocumentStorage::validationRules(required: true),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'village_service_id.required' => 'Layanan desa wajib dipilih.',
            'village_service_id.integer' => 'Identitas layanan tidak valid.',
            'village_service_id.exists' => 'Layanan yang dipilih tidak tersedia atau belum terverifikasi resmi.',
            'applicant_name.required' => 'Nama pemohon wajib diisi.',
            'applicant_name.string' => 'Nama pemohon harus berupa teks.',
            'applicant_name.max' => 'Nama pemohon maksimal 150 karakter.',
            'applicant_phone.required' => 'Nomor telepon pemohon wajib diisi.',
            'applicant_phone.string' => 'Nomor telepon pemohon harus berupa teks.',
            'applicant_phone.max' => 'Nomor telepon pemohon maksimal 30 karakter.',
            'applicant_address.required' => 'Alamat pemohon wajib diisi.',
            'applicant_address.string' => 'Alamat pemohon harus berupa teks.',
            'applicant_address.max' => 'Alamat pemohon maksimal 1000 karakter.',
            'purpose_notes.string' => 'Catatan keperluan harus berupa teks.',
            'purpose_notes.max' => 'Catatan keperluan maksimal 2000 karakter.',
            'form_payload.array' => 'Format data tambahan formulir tidak valid.',
            'form_payload.max' => 'Jumlah isian formulir tambahan melebihi batas.',
            'documents.array' => 'Format daftar dokumen tidak valid.',
            'documents.max' => 'Jumlah dokumen maksimal 10 berkas per pengajuan.',
            'documents.*.document_label.required' => 'Nama dokumen persyaratan wajib diisi.',
            'documents.*.document_label.string' => 'Nama dokumen persyaratan harus berupa teks.',
            'documents.*.document_label.max' => 'Nama dokumen persyaratan maksimal 200 karakter.',
            'documents.*.requirement_key.string' => 'Penanda syarat dokumen harus berupa teks.',
            'documents.*.requirement_key.max' => 'Penanda syarat dokumen maksimal 100 karakter.',
            ...PrivateSubmissionDocumentStorage::validationMessages('documents.*.file'),
        ];
    }
}
