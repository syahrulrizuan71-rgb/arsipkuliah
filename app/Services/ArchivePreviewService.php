<?php

namespace App\Services;

use App\Support\ByteFormatter;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ArchivePreviewService
{
    public const MAX_TEXT_PREVIEW_BYTES = 262144; // 256 KB

    public const MAX_ZIP_PREVIEW_ENTRIES = 200;

    /**
     * Map a file extension to a supported preview mode.
     */
    public function previewType(string $extension): string
    {
        return match (strtolower(trim($extension, '. '))) {
            'pdf' => 'pdf',
            'jpg', 'jpeg', 'png', 'webp' => 'image',
            'txt' => 'text',
            'zip' => 'zip',
            'docx' => 'docx',
            'xlsx' => 'xlsx',
            default => 'none',
        };
    }

    public function canPreviewExtension(string $extension): bool
    {
        return $this->previewType($extension) !== 'none';
    }

    /**
     * Stream a previewable binary file inline with strict safe Content-Type and nosniff header.
     */
    public function streamInline(
        string $path,
        string $originalFilename,
        string $extension,
        string $disk = FileStorageService::PRIVATE_DISK,
    ): StreamedResponse {
        $filesystem = $this->adapter($disk);

        if (blank($path) || ! $filesystem->exists($path)) {
            abort(404, 'File tidak ditemukan.');
        }

        $ext = strtolower(trim($extension, '. '));
        $contentType = match ($ext) {
            'pdf' => 'application/pdf',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            default => abort(415, 'Format file ini belum mendukung pratinjau langsung.'),
        };

        $safeName = trim(str_replace(['/', '\\', "\r", "\n", '"'], '_', $originalFilename));
        if ($safeName === '') {
            $safeName = basename($path);
        }

        return $filesystem->response($path, $safeName, [
            'Content-Type' => $contentType,
            'Content-Disposition' => 'inline; filename="'.$safeName.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * Safely read up to MAX_TEXT_PREVIEW_BYTES of a plain text archive for preview.
     *
     * @return array{type: string, content: string, truncated: bool, total_bytes: int}
     */
    public function readTextPreview(
        string $path,
        string $disk = FileStorageService::PRIVATE_DISK,
        int $maxBytes = self::MAX_TEXT_PREVIEW_BYTES,
    ): array {
        $filesystem = $this->adapter($disk);

        if (blank($path) || ! $filesystem->exists($path)) {
            abort(404, 'File tidak ditemukan.');
        }

        $totalBytes = (int) $filesystem->size($path);
        $stream = $filesystem->readStream($path);
        if (! is_resource($stream)) {
            abort(404, 'File tidak dapat dibaca.');
        }

        $raw = (string) fread($stream, $maxBytes + 1);
        fclose($stream);

        $truncated = strlen($raw) > $maxBytes;
        if ($truncated) {
            $raw = substr($raw, 0, $maxBytes);
        }

        // Normalize to valid UTF-8 so JSON encoding never fails on legacy encodings
        $content = mb_convert_encoding($raw, 'UTF-8', 'UTF-8, ISO-8859-1, Windows-1252');

        return [
            'type' => 'text',
            'content' => $content,
            'truncated' => $truncated,
            'total_bytes' => $totalBytes,
        ];
    }

    /**
     * Inspect ZIP archive entries without extracting anything to disk.
     * Uses ZipArchive when available, with a pure-PHP Central Directory fallback
     * so it works even when ext-zip is disabled.
     *
     * @return array{
     *     type: string,
     *     total_entries: int,
     *     truncated: bool,
     *     entries: list<array{name: string, size_bytes: int, size_formatted: string, is_dir: bool}>
     * }
     */
    public function inspectZipEntries(
        string $path,
        string $disk = FileStorageService::PRIVATE_DISK,
        int $maxEntries = self::MAX_ZIP_PREVIEW_ENTRIES,
    ): array {
        $filesystem = $this->adapter($disk);

        if (blank($path) || ! $filesystem->exists($path)) {
            abort(404, 'File tidak ditemukan.');
        }

        $absolutePath = $filesystem->path($path);

        if (class_exists(\ZipArchive::class)) {
            return $this->inspectWithZipArchive($absolutePath, $maxEntries);
        }

        return $this->inspectZipCentralDirectory($absolutePath, $maxEntries);
    }

    /**
     * @return array{
     *     type: string,
     *     total_entries: int,
     *     truncated: bool,
     *     entries: list<array{name: string, size_bytes: int, size_formatted: string, is_dir: bool}>
     * }
     */
    private function inspectWithZipArchive(string $absolutePath, int $maxEntries): array
    {
        $zip = new \ZipArchive;
        if ($zip->open($absolutePath) !== true) {
            return [
                'type' => 'zip',
                'total_entries' => 0,
                'truncated' => false,
                'entries' => [],
            ];
        }

        $totalEntries = $zip->numFiles;
        $limit = min($totalEntries, $maxEntries);
        $entries = [];

        for ($i = 0; $i < $limit; $i++) {
            $stat = $zip->statIndex($i);
            if (! is_array($stat)) {
                continue;
            }

            $name = (string) ($stat['name'] ?? '');
            $isDir = str_ends_with($name, '/');
            $sizeBytes = (int) ($stat['size'] ?? 0);

            $entries[] = [
                'name' => $name,
                'size_bytes' => $sizeBytes,
                'size_formatted' => $isDir ? 'Folder' : ByteFormatter::format($sizeBytes),
                'is_dir' => $isDir,
            ];
        }

        $zip->close();

        return [
            'type' => 'zip',
            'total_entries' => $totalEntries,
            'truncated' => $totalEntries > $maxEntries,
            'entries' => $entries,
        ];
    }

    /**
     * Pure-PHP ZIP Central Directory inspector (reads header structs only, never decompresses).
     *
     * @return array{
     *     type: string,
     *     total_entries: int,
     *     truncated: bool,
     *     entries: list<array{name: string, size_bytes: int, size_formatted: string, is_dir: bool}>
     * }
     */
    private function inspectZipCentralDirectory(string $absolutePath, int $maxEntries): array
    {
        $handle = @fopen($absolutePath, 'rb');
        if (! is_resource($handle)) {
            return [
                'type' => 'zip',
                'total_entries' => 0,
                'truncated' => false,
                'entries' => [],
            ];
        }

        try {
            $fileSize = (int) filesize($absolutePath);
            if ($fileSize < 22) {
                return ['type' => 'zip', 'total_entries' => 0, 'truncated' => false, 'entries' => []];
            }

            // Locate End of Central Directory (EOCD) signature PK\x05\x06 in the last 65,557 bytes
            $tailSize = min($fileSize, 65557);
            fseek($handle, $fileSize - $tailSize);
            $tail = (string) fread($handle, $tailSize);

            $eocdPos = strrpos($tail, "\x50\x4b\x05\x06");
            if ($eocdPos === false || strlen($tail) - $eocdPos < 22) {
                return ['type' => 'zip', 'total_entries' => 0, 'truncated' => false, 'entries' => []];
            }

            $eocd = unpack(
                'Vsignature/vdisk/vcdDisk/vdiskEntries/vtotalEntries/VcdSize/VcdOffset/vcommentLen',
                substr($tail, $eocdPos, 22)
            );
            if (! is_array($eocd)) {
                return ['type' => 'zip', 'total_entries' => 0, 'truncated' => false, 'entries' => []];
            }

            $totalEntries = (int) $eocd['totalEntries'];
            $cdOffset = (int) $eocd['cdOffset'];
            $cdSize = (int) $eocd['cdSize'];

            if ($cdOffset < 0 || $cdOffset >= $fileSize || $cdSize <= 0) {
                return ['type' => 'zip', 'total_entries' => 0, 'truncated' => false, 'entries' => []];
            }

            fseek($handle, $cdOffset);
            $entries = [];
            $offset = 0;

            for ($i = 0; $i < $totalEntries && count($entries) < $maxEntries && $offset + 46 <= $cdSize; $i++) {
                $headerBin = (string) fread($handle, 46);
                if (strlen($headerBin) < 46) {
                    break;
                }

                $hdr = unpack(
                    'Vsig/vverMade/vverNeed/vflags/vmethod/vmtime/vmdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen/vcommentLen/vdiskStart/vintAttr/VextAttr/VlocalOffset',
                    $headerBin
                );

                if (! is_array($hdr) || $hdr['sig'] !== 0x02014B50) {
                    break;
                }

                $nameLen = (int) $hdr['nameLen'];
                $extraLen = (int) $hdr['extraLen'];
                $commentLen = (int) $hdr['commentLen'];

                $rawName = $nameLen > 0 ? (string) fread($handle, $nameLen) : '';
                if ($extraLen + $commentLen > 0) {
                    fseek($handle, $extraLen + $commentLen, SEEK_CUR);
                }

                $offset += 46 + $nameLen + $extraLen + $commentLen;
                $name = mb_convert_encoding($rawName, 'UTF-8', 'UTF-8, ISO-8859-1, Windows-1252');
                $isDir = str_ends_with($name, '/');
                $sizeBytes = (int) $hdr['uncompSize'];

                $entries[] = [
                    'name' => $name,
                    'size_bytes' => $sizeBytes,
                    'size_formatted' => $isDir ? 'Folder' : ByteFormatter::format($sizeBytes),
                    'is_dir' => $isDir,
                ];
            }

            return [
                'type' => 'zip',
                'total_entries' => $totalEntries,
                'truncated' => $totalEntries > $maxEntries,
                'entries' => $entries,
            ];
        } finally {
            fclose($handle);
        }
    }

    private function adapter(string $disk): FilesystemAdapter
    {
        /** @var FilesystemAdapter $adapter */
        $adapter = Storage::disk($disk);

        return $adapter;
    }
}
