<?php

namespace App\Http\Requests\Student;

use App\Rules\NoProfanity;
use App\Services\ModerationService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'reason_category' => [
                'required',
                'string',
                Rule::in(array_keys(ModerationService::REASON_LABELS)),
            ],
            'description' => [
                'nullable',
                'string',
                'max:1000',
                'required_if:reason_category,other',
                new NoProfanity,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason_category.required' => 'Alasan pelaporan wajib dipilih.',
            'reason_category.in' => 'Alasan pelaporan tidak valid.',
            'description.required_if' => 'Penjelasan tambahan wajib diisi jika memilih alasan Lainnya.',
            'description.max' => 'Penjelasan tambahan maksimal 1000 karakter.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'description' => $this->filled('description') ? trim((string) $this->input('description')) : null,
        ]);
    }
}
