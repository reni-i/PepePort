<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PepeBotRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('message'))) {
            $this->merge([
                'message' => trim($this->input('message')),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'min:1', 'max:2000'],
            'history' => ['nullable', 'array', 'max:10'],
            'history.*.role' => ['required_with:history', 'string', Rule::in(['user', 'bot'])],
            'history.*.content' => ['required_with:history', 'string', 'max:1000'],
        ];
    }

    /**
     * Get custom validation messages for PepeBot input.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'message.required' => 'Pertanyaan tidak boleh kosong.',
            'message.string' => 'Format pertanyaan tidak valid.',
            'message.min' => 'Pertanyaan tidak boleh kosong.',
            'message.max' => 'Pertanyaan maksimal 2000 karakter.',
            'history.array' => 'Format riwayat percakapan tidak valid.',
            'history.max' => 'Riwayat percakapan maksimal 10 pesan.',
            'history.*.role.in' => 'Peran pada riwayat percakapan tidak valid.',
            'history.*.content.max' => 'Isi pesan pada riwayat maksimal 1000 karakter.',
        ];
    }
}
