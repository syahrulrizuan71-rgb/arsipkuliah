<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ResubmitVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $maxYear = now()->year + 1;

        return [
            'name' => ['required', 'string', 'max:150'],
            'study_program' => ['required', 'string', 'max:100'],
            'cohort_year' => ['required', 'integer', 'min:2010', "max:{$maxYear}"],
            'ktm' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'study_program.required' => 'Program studi wajib diisi.',
            'cohort_year.required' => 'Tahun angkatan wajib diisi.',
            'cohort_year.integer' => 'Tahun angkatan harus berupa angka.',
            'ktm.image' => 'File KTM harus berupa gambar yang valid.',
            'ktm.mimes' => 'Foto KTM harus berformat JPG, JPEG, atau PNG.',
            'ktm.max' => 'Ukuran foto KTM maksimal 2 MB.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'study_program' => trim((string) $this->input('study_program')),
        ]);
    }
}
