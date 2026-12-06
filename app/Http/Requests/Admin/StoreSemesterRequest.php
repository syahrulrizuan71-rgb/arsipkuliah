<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreSemesterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50', 'unique:semesters,name'],
            'order_number' => ['required', 'integer', 'min:1', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama semester wajib diisi.',
            'name.unique' => 'Nama semester sudah terdaftar.',
            'order_number.required' => 'Nomor urut wajib diisi.',
            'order_number.integer' => 'Nomor urut harus berupa angka.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'order_number' => $this->filled('order_number') ? (int) $this->input('order_number') : 1,
            'is_active' => $this->boolean('is_active', true),
        ]);
    }
}
