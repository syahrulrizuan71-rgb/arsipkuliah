<?php

namespace App\Http\Requests\Admin;

use App\Services\SystemSettingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateSystemSettingsRequest extends FormRequest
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
            'default_quota_mb' => ['required', 'integer', 'min:10', 'max:10240'],
            'max_file_size_mb' => ['required', 'integer', 'min:1', 'max:100'],
            'trash_retention_days' => ['required', 'integer', 'min:1', 'max:365'],
            'allowed_extensions' => ['required'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $raw = $this->input('allowed_extensions');

                if (! is_string($raw) && ! is_array($raw)) {
                    $validator->errors()->add('allowed_extensions', 'Daftar ekstensi yang diizinkan tidak valid.');

                    return;
                }

                $parsed = SystemSettingService::parseExtensions($raw);

                if ($parsed === []) {
                    $validator->errors()->add('allowed_extensions', 'Minimal harus ada 1 ekstensi file yang diizinkan.');

                    return;
                }

                $forbiddenFound = [];
                $invalidFormat = [];

                foreach ($parsed as $ext) {
                    if (! preg_match('/^[a-z0-9]{1,15}$/', $ext)) {
                        $invalidFormat[] = $ext;

                        continue;
                    }

                    if (in_array($ext, SystemSettingService::FORBIDDEN_EXTENSIONS, true)) {
                        $forbiddenFound[] = '.'.$ext;
                    }
                }

                if ($forbiddenFound !== []) {
                    $validator->errors()->add(
                        'allowed_extensions',
                        'Ekstensi berbahaya tidak boleh diizinkan: '.implode(', ', $forbiddenFound).'.'
                    );
                }

                if ($invalidFormat !== []) {
                    $validator->errors()->add(
                        'allowed_extensions',
                        'Format ekstensi tidak valid (hanya huruf/angka tanpa spasi): '.implode(', ', $invalidFormat).'.'
                    );
                }

                $encodedLength = strlen(json_encode($parsed) ?: '');
                if ($encodedLength > 255) {
                    $validator->errors()->add(
                        'allowed_extensions',
                        'Daftar ekstensi terlalu panjang untuk disimpan (maksimal 255 karakter JSON).'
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
            'default_quota_mb.required' => 'Kuota default (MB) wajib diisi.',
            'default_quota_mb.min' => 'Kuota default minimal 10 MB.',
            'default_quota_mb.max' => 'Kuota default maksimal 10.240 MB.',
            'max_file_size_mb.required' => 'Batas ukuran per file (MB) wajib diisi.',
            'max_file_size_mb.min' => 'Batas ukuran file minimal 1 MB.',
            'max_file_size_mb.max' => 'Batas ukuran file maksimal 100 MB.',
            'trash_retention_days.required' => 'Masa retensi Sampah wajib diisi.',
            'trash_retention_days.min' => 'Masa retensi minimal 1 hari.',
            'trash_retention_days.max' => 'Masa retensi maksimal 365 hari.',
            'allowed_extensions.required' => 'Daftar ekstensi file yang diizinkan wajib diisi.',
        ];
    }

    /**
     * @return list<string>
     */
    public function parsedAllowedExtensions(): array
    {
        return SystemSettingService::parseExtensions($this->input('allowed_extensions', ''));
    }
}
