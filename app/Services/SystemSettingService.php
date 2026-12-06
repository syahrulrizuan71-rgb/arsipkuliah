<?php

namespace App\Services;

use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SystemSettingService
{
    /**
     * Dangerous executable/script extensions strictly prohibited from being allowed.
     *
     * @var list<string>
     */
    public const FORBIDDEN_EXTENSIONS = [
        'php',
        'phtml',
        'php3',
        'php4',
        'php5',
        'phar',
        'exe',
        'msi',
        'bat',
        'cmd',
        'com',
        'sh',
        'bash',
        'js',
        'mjs',
        'cjs',
        'html',
        'htm',
        'xhtml',
        'svg',
        'svgz',
        'vbs',
        'ps1',
        'dll',
        'so',
        'cgi',
        'pl',
        'py',
        'rb',
        'jsp',
        'asp',
        'aspx',
    ];

    public function __construct(
        private readonly StorageQuotaService $quotaService,
        private readonly ActivityLogService $activityLog,
    ) {}

    /**
     * Load all editable system settings formatted for the Admin Settings form.
     *
     * @return array{
     *     default_quota_mb: int,
     *     max_file_size_mb: int,
     *     trash_retention_days: int,
     *     allowed_extensions: list<string>,
     *     allowed_extensions_text: string,
     *     last_updated_at: ?Carbon,
     *     last_updated_by: ?string
     * }
     */
    public function getEditableSettings(): array
    {
        $defaultQuotaBytes = $this->quotaService->getDefaultQuotaBytes();
        $maxFileSizeBytes = $this->quotaService->getMaxFileSizeBytes();
        $trashRetentionDays = $this->quotaService->getTrashRetentionDays();
        $allowedExtensions = $this->quotaService->getAllowedExtensions();

        $latestSetting = SystemSetting::with('updatedBy')
            ->latest('updated_at')
            ->first();

        return [
            'default_quota_mb' => max(1, (int) round($defaultQuotaBytes / (1024 * 1024))),
            'max_file_size_mb' => max(1, (int) round($maxFileSizeBytes / (1024 * 1024))),
            'trash_retention_days' => $trashRetentionDays,
            'allowed_extensions' => $allowedExtensions,
            'allowed_extensions_text' => implode(', ', $allowedExtensions),
            'last_updated_at' => $latestSetting?->updated_at,
            'last_updated_by' => $latestSetting?->updatedBy?->name,
        ];
    }

    /**
     * Update global system settings and record audit metadata (old vs new values).
     *
     * @param  array{
     *     default_quota_mb: int,
     *     max_file_size_mb: int,
     *     trash_retention_days: int,
     *     allowed_extensions: list<string>
     * }  $data
     */
    public function updateSettings(array $data, User $admin, ?Request $request = null): void
    {
        DB::transaction(function () use ($data, $admin, $request): void {
            $oldValues = [
                'default_quota_bytes' => $this->quotaService->getDefaultQuotaBytes(),
                'max_file_size_bytes' => $this->quotaService->getMaxFileSizeBytes(),
                'trash_retention_days' => $this->quotaService->getTrashRetentionDays(),
                'allowed_extensions' => $this->quotaService->getAllowedExtensions(),
            ];

            $newDefaultQuotaBytes = (int) $data['default_quota_mb'] * 1024 * 1024;
            $newMaxFileSizeBytes = (int) $data['max_file_size_mb'] * 1024 * 1024;
            $newRetentionDays = (int) $data['trash_retention_days'];
            $newAllowedExtensions = array_values(array_unique($data['allowed_extensions']));

            $payloads = [
                [
                    'setting_key' => 'default_quota_bytes',
                    'setting_value' => (string) $newDefaultQuotaBytes,
                    'value_type' => 'integer',
                    'description' => 'Batas kuota penyimpanan default per mahasiswa dalam bytes.',
                ],
                [
                    'setting_key' => 'max_file_size_bytes',
                    'setting_value' => (string) $newMaxFileSizeBytes,
                    'value_type' => 'integer',
                    'description' => 'Batas maksimal ukuran file per arsip dalam bytes.',
                ],
                [
                    'setting_key' => 'trash_retention_days',
                    'setting_value' => (string) $newRetentionDays,
                    'value_type' => 'integer',
                    'description' => 'Masa retensi arsip di Trash sebelum dihapus permanen otomatis (hari).',
                ],
                [
                    'setting_key' => 'allowed_extensions',
                    'setting_value' => json_encode($newAllowedExtensions, JSON_THROW_ON_ERROR),
                    'value_type' => 'json',
                    'description' => 'Daftar ekstensi file yang diizinkan untuk unggah arsip.',
                ],
            ];

            foreach ($payloads as $item) {
                SystemSetting::updateOrCreate(
                    ['setting_key' => $item['setting_key']],
                    [
                        'setting_value' => $item['setting_value'],
                        'value_type' => $item['value_type'],
                        'description' => $item['description'],
                        'updated_by' => $admin->id,
                    ]
                );
            }

            $this->activityLog->record(
                user: $admin,
                action: 'system_setting.updated',
                description: 'Administrator memperbarui pengaturan global sistem.',
                subject: null,
                metadata: [
                    'old' => $oldValues,
                    'new' => [
                        'default_quota_bytes' => $newDefaultQuotaBytes,
                        'max_file_size_bytes' => $newMaxFileSizeBytes,
                        'trash_retention_days' => $newRetentionDays,
                        'allowed_extensions' => $newAllowedExtensions,
                    ],
                ],
                request: $request,
            );
        });
    }

    /**
     * Parse a comma/whitespace-separated string or array into normalized extension list.
     *
     * @return list<string>
     */
    public static function parseExtensions(string|array $raw): array
    {
        $items = is_array($raw)
            ? $raw
            : preg_split('/[\s,;]+/', $raw, -1, PREG_SPLIT_NO_EMPTY);

        if (! is_array($items)) {
            return [];
        }

        $normalized = [];

        foreach ($items as $item) {
            $clean = strtolower(ltrim(trim((string) $item), '.'));
            if ($clean !== '') {
                $normalized[] = $clean;
            }
        }

        return array_values(array_unique($normalized));
    }
}
