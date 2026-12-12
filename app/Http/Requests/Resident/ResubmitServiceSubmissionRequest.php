<?php

namespace App\Http\Requests\Resident;

use App\Models\ServiceSubmission;
use App\Models\ServiceSubmissionDocument;
use App\Services\Media\PrivateSubmissionDocumentStorage;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ResubmitServiceSubmissionRequest extends FormRequest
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
        $routeSubmission = $this->route('submission');
        $submissionId = $routeSubmission instanceof ServiceSubmission
            ? $routeSubmission->id
            : (is_numeric($routeSubmission) ? (int) $routeSubmission : null);

        return [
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
            'replace_documents' => [
                'nullable',
                'array',
                'max:'.PrivateSubmissionDocumentStorage::MAX_DOCUMENTS_PER_SUBMISSION,
            ],
            'replace_documents.*.document_id' => [
                'required',
                'integer',
                'distinct',
                function (string $attribute, mixed $value, Closure $fail) use ($submissionId): void {
                    if ($submissionId === null || ! is_numeric($value)) {
                        $fail('Dokumen yang akan diganti tidak valid.');

                        return;
                    }

                    $exists = ServiceSubmissionDocument::query()
                        ->where('service_submission_id', $submissionId)
                        ->whereKey((int) $value)
                        ->exists();

                    if (! $exists) {
                        $fail('Dokumen yang dipilih bukan milik pengajuan ini.');
                    }
                },
            ],
            'replace_documents.*.document_label' => ['nullable', 'string', 'max:200'],
            'replace_documents.*.file' => PrivateSubmissionDocumentStorage::validationRules(required: true),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $routeSubmission = $this->route('submission');

            if (! $routeSubmission instanceof ServiceSubmission) {
                return;
            }

            $existingCount = $routeSubmission->documents()->count();
            $rawNew = $this->input('documents', []);
            $newCount = is_array($rawNew) ? count($rawNew) : 0;

            if (($existingCount + $newCount) > PrivateSubmissionDocumentStorage::MAX_DOCUMENTS_PER_SUBMISSION) {
                $validator->errors()->add(
                    'documents',
                    'Total dokumen setelah penambahan tidak boleh melebihi 10 berkas per pengajuan.',
                );
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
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
            'documents.array' => 'Format daftar dokumen tambahan tidak valid.',
            'documents.max' => 'Jumlah dokumen maksimal 10 berkas per pengajuan.',
            'documents.*.document_label.required' => 'Nama dokumen persyaratan wajib diisi.',
            'documents.*.document_label.string' => 'Nama dokumen persyaratan harus berupa teks.',
            'documents.*.document_label.max' => 'Nama dokumen persyaratan maksimal 200 karakter.',
            'documents.*.requirement_key.string' => 'Penanda syarat dokumen harus berupa teks.',
            'documents.*.requirement_key.max' => 'Penanda syarat dokumen maksimal 100 karakter.',
            'replace_documents.array' => 'Format dokumen pengganti tidak valid.',
            'replace_documents.max' => 'Jumlah penggantian dokumen maksimal 10 berkas.',
            'replace_documents.*.document_id.required' => 'ID dokumen yang diganti wajib disertakan.',
            'replace_documents.*.document_id.integer' => 'ID dokumen yang diganti tidak valid.',
            'replace_documents.*.document_id.distinct' => 'Dokumen yang sama tidak dapat diganti lebih dari satu kali dalam satu pengiriman.',
            'replace_documents.*.document_label.string' => 'Nama dokumen harus berupa teks.',
            'replace_documents.*.document_label.max' => 'Nama dokumen maksimal 200 karakter.',
            ...PrivateSubmissionDocumentStorage::validationMessages('documents.*.file'),
            ...PrivateSubmissionDocumentStorage::validationMessages('replace_documents.*.file'),
        ];
    }
}
