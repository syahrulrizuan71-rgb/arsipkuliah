<?php

namespace App\Http\Requests\Student;

use App\Rules\AllowedArchiveFile;
use App\Services\StorageQuotaService;
use App\Support\ByteFormatter;
use Illuminate\Foundation\Http\FormRequest;

class ReplaceArchiveFileRequest extends FormRequest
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
            'file' => ['required', 'file', "max:{$maxKilobytes}", new AllowedArchiveFile($quotaService)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'File pengganti wajib dipilih.',
            'file.file' => 'Unggahan harus berupa file yang valid.',
            'file.max' => 'Ukuran file pengganti melebihi batas maksimal '.ByteFormatter::format(app(StorageQuotaService::class)->getMaxFileSizeBytes()).'.',
        ];
    }
}
