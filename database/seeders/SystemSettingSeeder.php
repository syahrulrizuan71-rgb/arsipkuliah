<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SystemSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $settings = [
            [
                'setting_key' => 'default_quota_bytes',
                'setting_value' => '524288000',
                'value_type' => 'integer',
                'description' => 'Batas kuota penyimpanan default per mahasiswa dalam bytes (500 MB).',
            ],
            [
                'setting_key' => 'max_file_size_bytes',
                'setting_value' => '26214400',
                'value_type' => 'integer',
                'description' => 'Batas maksimal ukuran file per arsip dalam bytes (25 MB).',
            ],
            [
                'setting_key' => 'trash_retention_days',
                'setting_value' => '30',
                'value_type' => 'integer',
                'description' => 'Masa retensi arsip di Trash sebelum dihapus permanen otomatis (hari).',
            ],
            [
                'setting_key' => 'allowed_extensions',
                'setting_value' => json_encode([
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
                ], JSON_THROW_ON_ERROR),
                'value_type' => 'json',
                'description' => 'Daftar ekstensi file yang diizinkan untuk unggah arsip (14 ekstensi).',
            ],
        ];

        foreach ($settings as $setting) {
            SystemSetting::updateOrCreate(
                ['setting_key' => $setting['setting_key']],
                $setting
            );
        }
    }
}
