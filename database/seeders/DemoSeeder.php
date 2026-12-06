<?php

namespace Database\Seeders;

use App\Enums\ArchiveVisibility;
use App\Enums\ModerationStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Archive;
use App\Models\Category;
use App\Models\Favorite;
use App\Models\Semester;
use App\Models\StorageQuota;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\User;
use App\Services\StorageQuotaService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Optional presentation/demo seeder for STMIK IN Pekanbaru.
 *
 * Intentionally NOT called from DatabaseSeeder so `migrate:fresh --seed`
 * always produces a clean production-ready database.
 *
 * Usage: php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (
            User::where('role', UserRole::Admin->value)->doesntExist()
            || Category::count() === 0
            || Semester::count() === 0
            || Subject::count() === 0
        ) {
            $this->call(DatabaseSeeder::class);
        }

        $admin = User::where('role', UserRole::Admin->value)->firstOrFail();
        $defaultQuotaBytes = app(StorageQuotaService::class)->getDefaultQuotaBytes();

        $alya = $this->seedStudent(
            name: 'Alya Putri Ramadhan',
            email: 'alya.mahasiswa@arsipkuliah.test',
            nim: '2401001',
            studyProgram: 'Teknik Informatika',
            cohortYear: 2024,
            status: UserStatus::Active,
            verifier: $admin,
            quotaBytes: $defaultQuotaBytes,
        );

        $dimas = $this->seedStudent(
            name: 'Dimas Pratama',
            email: 'dimas.mahasiswa@arsipkuliah.test',
            nim: '2401002',
            studyProgram: 'Sistem Informasi',
            cohortYear: 2024,
            status: UserStatus::Active,
            verifier: $admin,
            quotaBytes: $defaultQuotaBytes,
        );

        $this->seedStudent(
            name: 'Nadia Salsabila',
            email: 'nadia.pending@arsipkuliah.test',
            nim: '2401003',
            studyProgram: 'Teknik Informatika',
            cohortYear: 2025,
            status: UserStatus::Pending,
            verifier: null,
            quotaBytes: null,
        );

        $categories = Category::all()->keyBy('slug');
        $fallbackCategory = Category::firstOrFail();
        $subjects = Subject::all()->values();
        $semesters = Semester::orderBy('order_number')->get()->values();

        $sampleArchives = [
            [
                'owner' => $alya,
                'title' => 'Laporan Praktikum Basis Data Relasional',
                'description' => 'Normalisasi tabel hingga 3NF, rancangan ERD, serta implementasi relasi foreign key MySQL.',
                'category' => $categories->get('laporan-praktikum') ?? $fallbackCategory,
                'subject' => $subjects->get(1) ?? $subjects->first(),
                'semester' => $semesters->get(2) ?? $semesters->first(),
                'academic_year' => '2026/2027',
                'visibility' => ArchiveVisibility::Public,
                'allow_download' => true,
                'filename' => 'laporan-praktikum-basis-data.pdf',
                'extension' => 'pdf',
                'mime_type' => 'application/pdf',
                'content' => $this->minimalPdfBytes('Laporan Praktikum Basis Data Relasional - STMIK IN Pekanbaru'),
            ],
            [
                'owner' => $alya,
                'title' => 'Slide Presentasi Rekayasa Perangkat Lunak',
                'description' => 'Ringkasan metode pengembangan perangkat lunak terstruktur dan agile (hanya baca metadata).',
                'category' => $categories->get('presentasi') ?? $fallbackCategory,
                'subject' => $subjects->get(3) ?? $subjects->first(),
                'semester' => $semesters->get(3) ?? $semesters->first(),
                'academic_year' => '2026/2027',
                'visibility' => ArchiveVisibility::Public,
                'allow_download' => false,
                'filename' => 'presentasi-rpl-pertemuan-5.pdf',
                'extension' => 'pdf',
                'mime_type' => 'application/pdf',
                'content' => $this->minimalPdfBytes('Slide Presentasi Rekayasa Perangkat Lunak - ARSIPKULIAH'),
            ],
            [
                'owner' => $alya,
                'title' => 'Draft Catatan UTS Algoritma & Struktur Data',
                'description' => 'Catatan pribadi persiapan ujian tengah semester (kompleksitas waktu dan struktur pohon).',
                'category' => $categories->get('tugas-kuliah') ?? $fallbackCategory,
                'subject' => $subjects->get(0) ?? $subjects->first(),
                'semester' => $semesters->get(1) ?? $semesters->first(),
                'academic_year' => '2025/2026',
                'visibility' => ArchiveVisibility::Private,
                'allow_download' => true,
                'filename' => 'catatan-uts-algoritma.txt',
                'extension' => 'txt',
                'mime_type' => 'text/plain',
                'content' => "Catatan UTS Algoritma & Struktur Data\nSTMIK IN Pekanbaru\n\n1. Array & Linked List\n2. Stack & Queue\n3. Binary Search Tree\n",
            ],
            [
                'owner' => $dimas,
                'title' => 'Makalah Arsitektur Aplikasi Web Laravel',
                'description' => 'Pembahasan pola MVC, Service Layer, Policy, dan keamanan private storage pada Laravel.',
                'category' => $categories->get('makalah') ?? $fallbackCategory,
                'subject' => $subjects->get(2) ?? $subjects->first(),
                'semester' => $semesters->get(4) ?? $semesters->first(),
                'academic_year' => '2026/2027',
                'visibility' => ArchiveVisibility::Public,
                'allow_download' => true,
                'filename' => 'makalah-arsitektur-laravel.pdf',
                'extension' => 'pdf',
                'mime_type' => 'application/pdf',
                'content' => $this->minimalPdfBytes('Makalah Arsitektur Aplikasi Web Laravel - Dimas Pratama'),
            ],
            [
                'owner' => $dimas,
                'title' => 'Source Code Mini Project Katalog Perpustakaan',
                'description' => 'Arsip source code proyek mata kuliah Pemrograman Web dikompres dalam format ZIP.',
                'category' => $categories->get('project-source-code') ?? $fallbackCategory,
                'subject' => $subjects->get(2) ?? $subjects->first(),
                'semester' => $semesters->get(4) ?? $semesters->first(),
                'academic_year' => '2026/2027',
                'visibility' => ArchiveVisibility::Private,
                'allow_download' => true,
                'filename' => 'mini-project-katalog-perpustakaan.zip',
                'extension' => 'zip',
                'mime_type' => 'application/zip',
                'content' => $this->minimalZipBytes(),
            ],
        ];

        $seededPublicArchive = null;

        foreach ($sampleArchives as $item) {
            /** @var User $owner */
            $owner = $item['owner'];
            $archive = $this->seedArchive($owner, $item);

            if ($seededPublicArchive === null && $owner->id === $alya->id && $archive->visibility === ArchiveVisibility::Public) {
                $seededPublicArchive = $archive;
            }
        }

        foreach ([$alya, $dimas] as $activeStudent) {
            $usedBytes = (int) Archive::withTrashed()
                ->where('user_id', $activeStudent->id)
                ->sum('file_size_bytes');

            StorageQuota::where('user_id', $activeStudent->id)->update([
                'used_bytes' => $usedBytes,
            ]);
        }

        if ($seededPublicArchive !== null) {
            Favorite::firstOrCreate([
                'user_id' => $dimas->id,
                'archive_id' => $seededPublicArchive->id,
            ]);
        }
    }

    private function seedStudent(
        string $name,
        string $email,
        string $nim,
        string $studyProgram,
        int $cohortYear,
        UserStatus $status,
        ?User $verifier,
        ?int $quotaBytes,
    ): User {
        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make('password'),
                'role' => UserRole::Student,
                'status' => $status,
                'email_verified_at' => now(),
            ],
        );

        $ktmPath = "ktm/{$user->id}/ktm-demo.png";

        if (! Storage::disk('local')->exists($ktmPath)) {
            Storage::disk('local')->put($ktmPath, $this->minimalPngBytes());
        }

        StudentProfile::firstOrCreate(
            ['user_id' => $user->id],
            [
                'nim' => $nim,
                'study_program' => $studyProgram,
                'cohort_year' => $cohortYear,
                'ktm_path' => $ktmPath,
                'verified_by' => $verifier?->id,
                'verified_at' => $verifier ? now()->subDays(3) : null,
            ],
        );

        if ($quotaBytes !== null) {
            StorageQuota::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'quota_bytes' => $quotaBytes,
                    'used_bytes' => 0,
                ],
            );
        }

        return $user;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function seedArchive(User $owner, array $item): Archive
    {
        $existing = Archive::withTrashed()
            ->where('user_id', $owner->id)
            ->where('title', $item['title'])
            ->first();

        if ($existing !== null) {
            if (! Storage::disk('local')->exists($existing->file_path)) {
                Storage::disk('local')->put($existing->file_path, $item['content']);
            }

            return $existing;
        }

        $uuid = (string) Str::uuid();
        $storedFilename = $uuid.'.'.$item['extension'];
        $filePath = "archives/{$owner->id}/".now()->format('Y/m')."/{$storedFilename}";
        $bytes = (string) $item['content'];

        Storage::disk('local')->put($filePath, $bytes);

        return Archive::create([
            'uuid' => $uuid,
            'user_id' => $owner->id,
            'category_id' => $item['category']->id,
            'subject_id' => $item['subject']?->id,
            'semester_id' => $item['semester']->id,
            'academic_year' => $item['academic_year'],
            'title' => $item['title'],
            'description' => $item['description'],
            'visibility' => $item['visibility'],
            'allow_download' => $item['allow_download'],
            'moderation_status' => ModerationStatus::Normal,
            'original_filename' => $item['filename'],
            'stored_filename' => $storedFilename,
            'storage_disk' => 'local',
            'file_path' => $filePath,
            'mime_type' => $item['mime_type'],
            'extension' => $item['extension'],
            'file_size_bytes' => strlen($bytes),
            'download_count' => 0,
        ]);
    }

    private function minimalPngBytes(): string
    {
        return (string) base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
            true,
        );
    }

    private function minimalPdfBytes(string $label): string
    {
        $safeLabel = preg_replace('/[^A-Za-z0-9 \-_.:\/]/', '', $label) ?: 'ARSIPKULIAH Demo Document';

        return "%PDF-1.4\n"
            ."1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n"
            ."2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n"
            ."3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj\n"
            .'4 0 obj << /Length '.(strlen($safeLabel) + 45)." >> stream\nBT /F1 14 Tf 50 720 Td ({$safeLabel}) Tj ET\nendstream endobj\n"
            ."5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n"
            ."xref\n0 6\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \n0000000241 00000 n \n0000000390 00000 n \n"
            ."trailer << /Size 6 /Root 1 0 R >>\nstartxref\n460\n%%EOF\n";
    }

    private function minimalZipBytes(): string
    {
        // Valid empty ZIP archive (End of Central Directory record: PK\x05\x06 + 18 zero bytes)
        return "PK\x05\x06".str_repeat("\x00", 18);
    }
}
