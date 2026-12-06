<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateQuotaRequest extends FormRequest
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
            'quota_mb' => ['required', 'integer', 'min:10', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'quota_mb.required' => 'Batas kuota (MB) wajib diisi.',
            'quota_mb.integer' => 'Batas kuota harus berupa bilangan bulat (MB).',
            'quota_mb.min' => 'Batas kuota minimal 10 MB.',
            'quota_mb.max' => 'Batas kuota maksimal 10.240 MB (10 GB).',
        ];
    }

    public function quotaBytes(): int
    {
        return (int) $this->validated('quota_mb') * 1024 * 1024;
    }
}
