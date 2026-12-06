<?php

namespace App\Services;

use App\Exceptions\QuotaExceededException;
use App\Models\Archive;
use App\Models\Category;
use App\Models\StorageQuota;
use App\Models\SystemSetting;
use App\Models\User;
use App\Support\ByteFormatter;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Schema;
use Throwable;

class StorageQuotaService
{
    public const DEFAULT_QUOTA_BYTES = 524288000; // 500 MB

    public const DEFAULT_MAX_FILE_SIZE_BYTES = 26214400; // 25 MB

    public const DEFAULT_TRASH_RETENTION_DAYS = 30;

    /**
     * @var list<string>
     */
    public const DEFAULT_ALLOWED_EXTENSIONS = [
        'pdf',
        'doc',
        'docx',
        'xls',
        'xlsx',
        'ppt',
        'pptx',
        'txt',
        'jpg',
        'jpeg',
        'png',
        'webp',
        'zip',
        'rar',
    ];

    public function getDefaultQuotaBytes(): int
    {
        $value = $this->settingValue('default_quota_bytes');
        $bytes = is_numeric($value) ? (int) $value : 0;

        return $bytes > 0 ? $bytes : self::DEFAULT_QUOTA_BYTES;
    }

    public function getMaxFileSizeBytes(): int
    {
        $value = $this->settingValue('max_file_size_bytes');
        $bytes = is_numeric($value) ? (int) $value : 0;

        return $bytes > 0 ? $bytes : self::DEFAULT_MAX_FILE_SIZE_BYTES;
    }

    /**
     * @return list<string>
     */
    public function getAllowedExtensions(): array
    {
        $raw = $this->settingValue('allowed_extensions');

        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);

            if (is_array($decoded) && $decoded !== []) {
                return array_values(array_unique(array_map(
                    static fn (mixed $ext): string => strtolower(trim((string) $ext)),
                    $decoded,
                )));
            }
        }

        return self::DEFAULT_ALLOWED_EXTENSIONS;
    }

    private function settingValue(string $key): mixed
    {
        try {
            if (! Schema::hasTable('system_settings')) {
                return null;
            }

            return SystemSetting::where('setting_key', $key)->value('setting_value');
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Lock the student's storage_quotas row inside an active DB transaction.
     */
    public function lockQuotaForUser(User $user): StorageQuota
    {
        $quota = StorageQuota::where('user_id', $user->id)
            ->lockForUpdate()
            ->first();

        if ($quota !== null) {
            return $quota;
        }

        StorageQuota::firstOrCreate(
            ['user_id' => $user->id],
            [
                'quota_bytes' => $this->getDefaultQuotaBytes(),
                'used_bytes' => 0,
            ],
        );

        return StorageQuota::where('user_id', $user->id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * Validate and add file bytes to a locked StorageQuota record.
     *
     * @throws QuotaExceededException
     */
    public function allocate(StorageQuota $quota, int $fileSizeBytes): StorageQuota
    {
        $requiredBytes = max(0, $fileSizeBytes);
        $availableBytes = max(0, $quota->quota_bytes - $quota->used_bytes);

        if (($quota->used_bytes + $requiredBytes) > $quota->quota_bytes) {
            throw new QuotaExceededException(
                requiredBytes: $requiredBytes,
                availableBytes: $availableBytes,
                message: sprintf(
                    'Sisa kuota penyimpanan tidak mencukupi. Tersisa %s, sedangkan ukuran file %s.',
                    ByteFormatter::format($availableBytes),
                    ByteFormatter::format($requiredBytes),
                ),
            );
        }

        $quota->used_bytes += $requiredBytes;
        $quota->save();

        return $quota;
    }

    /**
     * Validate and adjust used_bytes by the delta between new and old file sizes (FR-12).
     *
     * @throws QuotaExceededException
     */
    public function adjustDelta(StorageQuota $quota, int $oldSizeBytes, int $newSizeBytes): StorageQuota
    {
        $delta = max(0, $newSizeBytes) - max(0, $oldSizeBytes);

        if ($delta > 0 && ($quota->used_bytes + $delta) > $quota->quota_bytes) {
            $availableBytes = max(0, $quota->quota_bytes - $quota->used_bytes);

            throw new QuotaExceededException(
                requiredBytes: $delta,
                availableBytes: $availableBytes,
                message: sprintf(
                    'Sisa kuota tidak mencukupi untuk penggantian file. Tambahan yang dibutuhkan %s, sedangkan sisa kuota %s.',
                    ByteFormatter::format($delta),
                    ByteFormatter::format($availableBytes),
                ),
            );
        }

        $quota->used_bytes = max(0, $quota->used_bytes + $delta);
        $quota->save();

        return $quota;
    }

    /**
     * Release used bytes safely (never below zero).
     */
    public function release(StorageQuota $quota, int $fileSizeBytes): StorageQuota
    {
        $quota->used_bytes = max(0, $quota->used_bytes - max(0, $fileSizeBytes));
        $quota->save();

        return $quota;
    }

    public function getTrashRetentionDays(): int
    {
        $value = $this->settingValue('trash_retention_days');
        $days = is_numeric($value) ? (int) $value : 0;

        return $days > 0 ? $days : self::DEFAULT_TRASH_RETENTION_DAYS;
    }

    /**
     * Compute display summary for UI widgets.
     *
     * @return array{
     *     used_bytes: int,
     *     quota_bytes: int,
     *     remaining_bytes: int,
     *     percentage: float,
     *     percentage_rounded: int,
     *     status_level: string,
     *     bar_color: string,
     *     used_formatted: string,
     *     quota_formatted: string,
     *     remaining_formatted: string
     * }
     */
    public function summarize(?StorageQuota $quota): array
    {
        $quotaBytes = $quota?->quota_bytes ?? self::DEFAULT_QUOTA_BYTES;
        $usedBytes = $quota?->used_bytes ?? 0;
        $remainingBytes = max(0, $quotaBytes - $usedBytes);

        $percentage = $quotaBytes > 0
            ? min(100.0, round(($usedBytes / $quotaBytes) * 100, 1))
            : 0.0;

        $statusLevel = match (true) {
            $percentage > 95 => 'danger',
            $percentage > 80 => 'warning',
            default => 'normal',
        };

        $barColor = match ($statusLevel) {
            'danger' => 'bg-red-500',
            'warning' => 'bg-amber-500',
            default => 'bg-neutral-900',
        };

        return [
            'used_bytes' => $usedBytes,
            'quota_bytes' => $quotaBytes,
            'remaining_bytes' => $remainingBytes,
            'percentage' => $percentage,
            'percentage_rounded' => (int) round($percentage),
            'status_level' => $statusLevel,
            'bar_color' => $barColor,
            'used_formatted' => ByteFormatter::format($usedBytes),
            'quota_formatted' => ByteFormatter::format($quotaBytes),
            'remaining_formatted' => ByteFormatter::format($remainingBytes),
        ];
    }

    /**
     * Build full storage breakdown (summary, active per-category usage, Trash usage, top 5 largest files).
     *
     * @return array{
     *     summary: array<string, mixed>,
     *     categories: list<array{
     *         id: int,
     *         name: string,
     *         slug: string,
     *         files_count: int,
     *         bytes: int,
     *         formatted: string,
     *         percentage: float
     *     }>,
     *     trash: array{
     *         files_count: int,
     *         bytes: int,
     *         formatted: string,
     *         percentage: float
     *     },
     *     largest_archives: Collection<int, Archive>,
     *     retention_days: int
     * }
     */
    public function getStorageBreakdown(User $user): array
    {
        $user->loadMissing('storageQuota');
        $summary = $this->summarize($user->storageQuota);
        $quotaBytes = max(1, $summary['quota_bytes']);

        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')
            ->withCount([
                'archives' => function ($query) use ($user): void {
                    $query->where('user_id', $user->id);
                },
            ])
            ->withSum([
                'archives' => function ($query) use ($user): void {
                    $query->where('user_id', $user->id);
                },
            ], 'file_size_bytes')
            ->get()
            ->map(function (Category $category) use ($quotaBytes): array {
                $bytes = (int) ($category->archives_sum_file_size_bytes ?? 0);

                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'files_count' => (int) $category->archives_count,
                    'bytes' => $bytes,
                    'formatted' => ByteFormatter::format($bytes),
                    'percentage' => min(100.0, round(($bytes / $quotaBytes) * 100, 1)),
                ];
            })
            ->values()
            ->all();

        $trashStats = Archive::onlyTrashed()
            ->where('user_id', $user->id)
            ->selectRaw('COUNT(*) as files_count, COALESCE(SUM(file_size_bytes), 0) as total_bytes')
            ->first();

        $trashBytes = (int) ($trashStats?->total_bytes ?? 0);
        $trashCount = (int) ($trashStats?->files_count ?? 0);

        $largestArchives = $user->archives()
            ->with(['category', 'subject', 'semester'])
            ->orderByDesc('file_size_bytes')
            ->limit(5)
            ->get();

        return [
            'summary' => $summary,
            'categories' => $categories,
            'trash' => [
                'files_count' => $trashCount,
                'bytes' => $trashBytes,
                'formatted' => ByteFormatter::format($trashBytes),
                'percentage' => min(100.0, round(($trashBytes / $quotaBytes) * 100, 1)),
            ],
            'largest_archives' => $largestArchives,
            'retention_days' => $this->getTrashRetentionDays(),
        ];
    }
}
