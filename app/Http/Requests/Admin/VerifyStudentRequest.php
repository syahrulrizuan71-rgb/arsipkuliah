<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class VerifyStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'verification_note' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'verification_note.required' => 'Alasan penolakan wajib diisi agar mahasiswa mengetahui apa yang perlu diperbaiki.',
            'verification_note.min' => 'Alasan penolakan minimal 5 karakter.',
            'verification_note.max' => 'Alasan penolakan maksimal 1000 karakter.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'verification_note' => trim((string) $this->input('verification_note')),
        ]);
    }
}
