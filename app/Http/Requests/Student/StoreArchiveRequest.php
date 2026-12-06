<?php

namespace App\Http\Requests\Student;

use App\Enums\ArchiveVisibility;
use App\Rules\AllowedArchiveFile;
use App\Services\StorageQuotaService;
use App\Support\ByteFormatter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreArchiveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(StorageQuotaService $quotaService): array
    {
        $maxKilobytes = (int) ceil($quotaService->getMaxFileSizeBytes() / 1024);

        return [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where('is_active', true),
            ],
            'subject_id' => [
                'nullable',
                'integer',
                Rule::exists('subjects', 'id')->where('is_active', true),
            ],
            'custom_subject_name' => ['nullable', 'string', 'max:150'],
            'semester_id' => [
                'required',
                'integer',
                Rule::exists('semesters', 'id')->where('is_active', true),
            ],
            'academic_year' => ['required', 'string', 'max:20', 'regex:/^\d{4}\/\d{4}$/'],
            'visibility' => ['required', 'string', Rule::in(ArchiveVisibility::values())],
            'allow_download' => ['nullable', 'boolean'],
            'file' => ['required', 'file', "max:{$maxKilobytes}", new AllowedArchiveFile($quotaService)],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $hasSubject = filled($this->input('subject_id'));
                $hasCustomSubject = filled($this->input('custom_subject_name'));

                if (! $hasSubject && ! $hasCustomSubject) {
                    $validator->errors()->add(
                        'subject_id',
                        'Pilih mata kuliah dari daftar atau tulis nama mata kuliah secara manual pada opsi Lainnya.'
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul arsip wajib diisi.',
            'title.max' => 'Judul arsip maksimal 200 karakter.',
            'category_id.required' => 'Kategori arsip wajib dipilih.',
            'category_id.exists' => 'Kategori yang dipilih tidak valid atau nonaktif.',
            'subject_id.exists' => 'Mata kuliah yang dipilih tidak valid atau nonaktif.',
            'semester_id.required' => 'Semester wajib dipilih.',
            'semester_id.exists' => 'Semester yang dipilih tidak valid atau nonaktif.',
            'academic_year.required' => 'Tahun akademik wajib diisi.',
            'academic_year.regex' => 'Format tahun akademik harus seperti 2026/2027.',
            'visibility.required' => 'Visibilitas arsip wajib dipilih.',
            'visibility.in' => 'Pilihan visibilitas tidak valid.',
            'file.required' => 'File arsip wajib dipilih.',
            'file.file' => 'Unggahan harus berupa file yang valid.',
            'file.max' => 'Ukuran file melebihi batas maksimal '.ByteFormatter::format(app(StorageQuotaService::class)->getMaxFileSizeBytes()).' per file.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $rawSubject = $this->input('subject_id');
        $normalizedSubjectId = ($rawSubject === '' || $rawSubject === 'other' || $rawSubject === null)
            ? null
            : $rawSubject;

        $this->merge([
            'title' => trim((string) $this->input('title')),
            'description' => $this->filled('description') ? trim((string) $this->input('description')) : null,
            'subject_id' => $normalizedSubjectId,
            'custom_subject_name' => $normalizedSubjectId === null
                ? trim((string) $this->input('custom_subject_name'))
                : null,
            'academic_year' => trim((string) $this->input('academic_year')),
            'visibility' => $this->input('visibility', ArchiveVisibility::Private->value),
        ]);
    }
}
