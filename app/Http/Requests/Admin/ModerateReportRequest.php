<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ModerateReportRequest extends FormRequest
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
            'decision' => ['required', 'string', Rule::in(['dismiss', 'unpublish'])],
            'admin_note' => [
                'nullable',
                'string',
                'max:1000',
                'required_if:decision,unpublish',
                Rule::when(
                    $this->input('decision') === 'unpublish',
                    ['min:5'],
                ),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision.required' => 'Keputusan moderasi wajib dipilih.',
            'decision.in' => 'Keputusan moderasi tidak valid.',
            'admin_note.required_if' => 'Alasan penarikan untuk pemilik arsip wajib diisi ketika menarik (Unpublish) arsip.',
            'admin_note.min' => 'Alasan penarikan untuk pemilik arsip minimal 5 karakter.',
            'admin_note.max' => 'Catatan moderasi maksimal 1000 karakter.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'admin_note' => $this->filled('admin_note') ? trim((string) $this->input('admin_note')) : null,
        ]);
    }
}
