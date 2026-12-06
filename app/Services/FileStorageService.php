<?php

namespace App\Services;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileStorageService
{
    public const PRIVATE_DISK = 'local';

    /**
     * Store an uploaded file on private storage using a safe UUID filename.
     *
     * @return array{
     *     stored_filename: string,
     *     file_path: string,
     *     storage_disk: string,
     *     mime_type: string,
     *     extension: string,
     *     file_size_bytes: int
     * }
     */
    public function store(
        UploadedFile $file,
        string $directory,
        string $disk = self::PRIVATE_DISK,
        ?string $uuid = null,
    ): array {
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
        $storedFilename = ($uuid ?: Str::uuid()->toString()).'.'.$extension;
        $cleanDirectory = trim($directory, '/');

        $storedPath = $file->storeAs($cleanDirectory, $storedFilename, ['disk' => $disk]);

        if ($storedPath === false) {
            throw new \RuntimeException('Gagal menyimpan file ke private storage.');
        }

        return [
            'stored_filename' => $storedFilename,
            'file_path' => $storedPath,
            'storage_disk' => $disk,
            'mime_type' => (string) ($file->getMimeType() ?: $file->getClientMimeType() ?: 'application/octet-stream'),
            'extension' => $extension,
            'file_size_bytes' => (int) $file->getSize(),
        ];
    }

    /**
     * Safely delete a file from private storage if it exists.
     */
    public function delete(?string $path, string $disk = self::PRIVATE_DISK): bool
    {
        if (blank($path)) {
            return false;
        }

        if (! Storage::disk($disk)->exists($path)) {
            return false;
        }

        return Storage::disk($disk)->delete($path);
    }

    /**
     * Stream a private file inline (e.g. KTM preview or avatar) with nosniff header.
     *
     * @param  array<string, string>  $headers
     */
    public function stream(string $path, string $disk = self::PRIVATE_DISK, array $headers = []): StreamedResponse
    {
        $filesystem = $this->adapter($disk);

        if (blank($path) || ! $filesystem->exists($path)) {
            abort(404, 'File tidak ditemukan.');
        }

        return $filesystem->response($path, null, array_merge([
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ], $headers));
    }

    /**
     * Force-download a private file with sanitized filename and nosniff header.
     *
     * @param  array<string, string>  $headers
     */
    public function download(
        string $path,
        string $originalFilename,
        string $disk = self::PRIVATE_DISK,
        array $headers = [],
    ): StreamedResponse {
        $filesystem = $this->adapter($disk);

        if (blank($path) || ! $filesystem->exists($path)) {
            abort(404, 'File tidak ditemukan.');
        }

        $safeName = trim(str_replace(['/', '\\', "\r", "\n", '"'], '_', $originalFilename));
        if ($safeName === '') {
            $safeName = basename($path);
        }

        return $filesystem->download($path, $safeName, array_merge([
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ], $headers));
    }

    private function adapter(string $disk): FilesystemAdapter
    {
        /** @var FilesystemAdapter $adapter */
        $adapter = Storage::disk($disk);

        return $adapter;
    }
}
