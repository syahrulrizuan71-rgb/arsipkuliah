<?php

namespace App\Rules;

use App\Services\StorageQuotaService;
use App\Support\ByteFormatter;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Translation\PotentiallyTranslatedString;

class AllowedArchiveFile implements ValidationRule
{
    /**
     * Dangerous executable/script MIME types strictly forbidden regardless of extension.
     *
     * @var list<string>
     */
    private const FORBIDDEN_MIMES = [
        'text/x-php',
        'application/x-php',
        'application/x-httpd-php',
        'application/x-httpd-php-source',
        'text/html',
        'application/xhtml+xml',
        'text/javascript',
        'application/javascript',
        'application/x-javascript',
        'application/x-msdownload',
        'application/x-dosexec',
        'application/x-executable',
        'application/x-elf',
        'application/x-sh',
        'text/x-shellscript',
        'application/x-bat',
        'application/x-msi',
        'image/svg+xml',
    ];

    /**
     * Safe MIME types per allowed extension.
     *
     * @var array<string, list<string>>
     */
    private const EXTENSION_MIME_MAP = [
        'pdf' => ['application/pdf', 'application/x-pdf', 'application/octet-stream', 'inode/x-empty'],
        'doc' => ['application/msword', 'application/vnd.ms-office', 'application/octet-stream', 'inode/x-empty'],
        'docx' => [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
            'application/octet-stream',
            'inode/x-empty',
        ],
        'xls' => ['application/vnd.ms-excel', 'application/vnd.ms-office', 'application/octet-stream', 'inode/x-empty'],
        'xlsx' => [
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/zip',
            'application/octet-stream',
            'inode/x-empty',
        ],
        'ppt' => ['application/vnd.ms-powerpoint', 'application/vnd.ms-office', 'application/octet-stream', 'inode/x-empty'],
        'pptx' => [
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'application/zip',
            'application/octet-stream',
            'inode/x-empty',
        ],
        'txt' => ['text/plain', 'inode/x-empty'],
        'jpg' => ['image/jpeg', 'image/pjpeg'],
        'jpeg' => ['image/jpeg', 'image/pjpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp'],
        'zip' => ['application/zip', 'application/x-zip-compressed', 'multipart/x-zip', 'application/octet-stream', 'inode/x-empty'],
        'rar' => ['application/vnd.rar', 'application/x-rar', 'application/x-rar-compressed', 'application/octet-stream', 'inode/x-empty'],
    ];

    public function __construct(
        private readonly StorageQuotaService $quotaService,
    ) {}

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            $fail('File yang diunggah tidak valid.');

            return;
        }

        $maxBytes = $this->quotaService->getMaxFileSizeBytes();
        $fileSize = (int) $value->getSize();

        if ($fileSize > $maxBytes) {
            $fail('Ukuran file melebihi batas maksimal '.ByteFormatter::format($maxBytes, 0).' per file.');

            return;
        }

        $allowedExtensions = $this->quotaService->getAllowedExtensions();
        $extension = strtolower($value->getClientOriginalExtension());

        if ($extension === '' || ! in_array($extension, $allowedExtensions, true)) {
            $fail('Format file tidak diizinkan. Untuk source code, silakan kompres terlebih dahulu menjadi .zip atau .rar.');

            return;
        }

        $detectedMime = strtolower((string) ($value->getMimeType() ?: ''));
        $clientMime = strtolower((string) ($value->getClientMimeType() ?: ''));

        if (
            in_array($detectedMime, self::FORBIDDEN_MIMES, true)
            || in_array($clientMime, self::FORBIDDEN_MIMES, true)
        ) {
            $fail('Jenis konten file terdeteksi tidak aman dan tidak diizinkan untuk diunggah.');

            return;
        }

        if (isset(self::EXTENSION_MIME_MAP[$extension]) && $detectedMime !== '') {
            if (! in_array($detectedMime, self::EXTENSION_MIME_MAP[$extension], true)) {
                $fail('Isi file tidak sesuai dengan ekstensi .'.$extension.' yang dipilih.');

                return;
            }
        }

        // Extra safeguard against spoofed PHP/HTML script payloads inside disguised files
        $realPath = $value->getRealPath();
        if ($realPath !== false && is_readable($realPath) && ! in_array($extension, ['zip', 'rar'], true)) {
            $handle = @fopen($realPath, 'rb');
            if ($handle === false) {
                $fail('File tidak dapat dibaca untuk pemeriksaan keamanan.');

                return;
            }

            $head = strtolower((string) fread($handle, 512));
            fclose($handle);

            if (
                str_contains($head, '<?php')
                || str_contains($head, '<script')
                || str_contains($head, '<!doctype html')
                || str_contains($head, '<html')
            ) {
                $fail('File terdeteksi mengandung skrip/HTML berbahaya dan ditolak.');
            }
        }
    }
}
