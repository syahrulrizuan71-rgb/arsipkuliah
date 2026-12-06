<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $maxYear = now()->year + 1;

        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'nim' => ['required', 'string', 'max:30', 'unique:student_profiles,nim'],
            'gender' => ['nullable', 'string', 'in:male,female'],
            'study_program' => ['required', 'string', 'max:100'],
            'cohort_year' => ['required', 'integer', 'min:2010', "max:{$maxYear}"],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'ktm' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'nim.required' => 'NIM wajib diisi.',
            'nim.unique' => 'NIM ini sudah terdaftar.',
            'gender.in' => 'Pilihan jenis kelamin tidak valid.',
            'study_program.required' => 'Program studi wajib diisi.',
            'cohort_year.required' => 'Tahun angkatan wajib diisi.',
            'cohort_year.integer' => 'Tahun angkatan harus berupa angka.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'ktm.required' => 'Foto KTM wajib diunggah untuk verifikasi kampus.',
            'ktm.image' => 'File KTM harus berupa gambar yang valid.',
            'ktm.mimes' => 'Foto KTM harus berformat JPG, JPEG, atau PNG.',
            'ktm.max' => 'Ukuran foto KTM maksimal 2 MB.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => strtolower(trim((string) $this->input('email'))),
            'nim' => trim((string) $this->input('nim')),
            'study_program' => trim((string) $this->input('study_program')),
        ]);
    }
}
