<?php

namespace Tests\Feature;

use App\Enums\ArchiveVisibility;
use App\Enums\ModerationStatus;
use App\Models\Archive;
use App\Models\Category;
use App\Models\Semester;
use App\Models\StorageQuota;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\User;
use App\Services\ArchiveService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArchivePreviewTest extends TestCase
{
    use RefreshDatabase;

    private function createActiveStudent(string $nim, string $name = 'Mahasiswa Preview'): User
    {
        $student = User::factory()->active()->create([
            'name' => $name,
            'email' => "mhs{$nim}@arsipkuliah.test",
            'password' => bcrypt('password123'),
        ]);

        StudentProfile::create([
            'user_id' => $student->id,
            'nim' => $nim,
            'gender' => 'male',
            'study_program' => 'Teknik Informatika',
            'cohort_year' => 2024,
            'ktm_path' => "ktm/{$student->id}/ktm.jpg",
        ]);

        StorageQuota::create([
            'user_id' => $student->id,
            'quota_bytes' => 524288000,
            'used_bytes' => 0,
        ]);

        return $student;
    }

    private function uploadArchive(
        User $owner,
        string $title,
        UploadedFile $file,
        ArchiveVisibility $visibility = ArchiveVisibility::Public,
        bool $allowDownload = true,
    ): Archive {
        $category = Category::where('is_active', true)->firstOrFail();
        $subject = Subject::where('is_active', true)->firstOrFail();
        $semester = Semester::where('is_active', true)->firstOrFail();

        return $this->app->make(ArchiveService::class)->create(
            user: $owner,
            data: [
                'title' => $title,
                'description' => 'Arsip uji pratinjau',
                'category_id' => $category->id,
                'subject_id' => $subject->id,
                'semester_id' => $semester->id,
                'academic_year' => '2025/2026',
                'visibility' => $visibility->value,
                'allow_download' => $allowDownload,
            ],
            file: $file,
        );
    }

    /**
     * Build a minimal valid uncompressed ZIP binary in pure PHP (works without ext-zip).
     *
     * @param  array<string, string>  $files
     */
    private function buildMinimalZipBinary(array $files): string
    {
        $localData = '';
        $centralDir = '';
        $offset = 0;

        foreach ($files as $name => $content) {
            $crc = crc32($content);
            $len = strlen($content);
            $nameLen = strlen($name);

            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034B50,
                20,
                0,
                0,
                0,
                0,
                $crc,
                $len,
                $len,
                $nameLen,
                0
            ).$name.$content;

            $centralHeader = pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50,
                20,
                20,
                0,
                0,
                0,
                0,
                $crc,
                $len,
                $len,
                $nameLen,
                0,
                0,
                0,
                0,
                0,
                $offset
            ).$name;

            $localData .= $localHeader;
            $centralDir .= $centralHeader;
            $offset += strlen($localHeader);
        }

        $eocd = pack(
            'VvvvvVVv',
            0x06054B50,
            0,
            0,
            count($files),
            count($files),
            strlen($centralDir),
            strlen($localData),
            0
        );

        return $localData.$centralDir.$eocd;
    }

    public function test_pdf_text_zip_docx_and_xlsx_previews_work_without_incrementing_download_count(): void
    {
        $this->seed();
        Storage::fake('local');

        $owner = $this->createActiveStudent('2409101', 'Pemilik File');
        $viewer = $this->createActiveStudent('2409102', 'Pembaca Publik');

        // 1. PDF inline preview
        $pdfArchive = $this->uploadArchive(
            $owner,
            'Modul PDF Basis Data',
            UploadedFile::fake()->createWithContent('modul.pdf', '%PDF-1.4 sample content'),
        );

        $pdfResponse = $this->actingAs($viewer)->get(route('student.archives.preview', $pdfArchive));
        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('Content-Type'));
        $this->assertStringContainsString('inline', (string) $pdfResponse->headers->get('Content-Disposition'));
        $this->assertSame(0, $pdfArchive->fresh()->download_count);

        // 2. TXT JSON preview
        $txtArchive = $this->uploadArchive(
            $owner,
            'Catatan Kuliah Algoritma',
            UploadedFile::fake()->createWithContent('catatan.txt', "Baris pertama\nBaris kedua"),
        );

        $this->actingAs($viewer)
            ->getJson(route('student.archives.preview', $txtArchive))
            ->assertOk()
            ->assertJson([
                'type' => 'text',
                'content' => "Baris pertama\nBaris kedua",
                'truncated' => false,
            ]);

        // 3. ZIP Central Directory JSON preview (works with or without ext-zip)
        $zipBytes = $this->buildMinimalZipBinary([
            'project/README.md' => '# Project Kuliah',
            'project/main.py' => 'print("hello")',
        ]);
        $zipArchive = $this->uploadArchive(
            $owner,
            'Source Code Python',
            UploadedFile::fake()->createWithContent('project.zip', $zipBytes),
        );

        $this->actingAs($viewer)
            ->getJson(route('student.archives.preview', $zipArchive))
            ->assertOk()
            ->assertJson([
                'type' => 'zip',
                'total_entries' => 2,
                'truncated' => false,
            ])
            ->assertJsonFragment(['name' => 'project/README.md', 'is_dir' => false])
            ->assertJsonFragment(['name' => 'project/main.py', 'is_dir' => false]);

        // 4. DOCX & XLSX inline streaming for client-side renderer
        $docxBytes = $this->buildMinimalZipBinary(['[Content_Types].xml' => '<Types/>', 'word/document.xml' => '<w:document/>']);
        $docxArchive = $this->uploadArchive(
            $owner,
            'Makalah Word',
            UploadedFile::fake()->createWithContent('makalah.docx', $docxBytes),
        );

        $docxResp = $this->actingAs($viewer)->get(route('student.archives.preview', $docxArchive));
        $docxResp->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            (string) $docxResp->headers->get('Content-Type')
        );

        $xlsxBytes = $this->buildMinimalZipBinary(['[Content_Types].xml' => '<Types/>', 'xl/workbook.xml' => '<workbook/>']);
        $xlsxArchive = $this->uploadArchive(
            $owner,
            'Rekap Nilai Excel',
            UploadedFile::fake()->createWithContent('rekap.xlsx', $xlsxBytes),
        );

        $xlsxResp = $this->actingAs($viewer)->get(route('student.archives.preview', $xlsxArchive));
        $xlsxResp->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $xlsxResp->headers->get('Content-Type')
        );
    }

    public function test_preview_enforces_privacy_allow_download_flag_and_admin_moderation_access(): void
    {
        $this->seed();
        Storage::fake('local');

        $admin = User::where('email', 'admin@arsipkuliah.test')->firstOrFail();
        $owner = $this->createActiveStudent('2409201', 'Pemilik Terbatas');
        $other = $this->createActiveStudent('2409202', 'Mahasiswa Lain');

        $noDownloadPublic = $this->uploadArchive(
            owner: $owner,
            title: 'PDF Lihat Detail Saja',
            file: UploadedFile::fake()->createWithContent('terbatas.pdf', '%PDF-1.4 restricted'),
            visibility: ArchiveVisibility::Public,
            allowDownload: false,
        );

        $privateArchive = $this->uploadArchive(
            owner: $owner,
            title: 'PDF Privat Pribadi',
            file: UploadedFile::fake()->createWithContent('privat.pdf', '%PDF-1.4 private'),
            visibility: ArchiveVisibility::Private,
            allowDownload: false,
        );

        // Other student is forbidden from previewing public archive when allow_download=false (FR-22)
        $this->actingAs($other)
            ->get(route('student.archives.preview', $noDownloadPublic))
            ->assertForbidden();

        $this->actingAs($other)
            ->getJson(route('student.archives.show', $noDownloadPublic))
            ->assertOk()
            ->assertJson([
                'can_download' => false,
                'can_preview' => false,
            ]);

        // Owner can still preview their own restricted/private archives
        $this->actingAs($owner)
            ->get(route('student.archives.preview', $noDownloadPublic))
            ->assertOk();

        $this->actingAs($owner)
            ->get(route('student.archives.preview', $privateArchive))
            ->assertOk();

        // Other student gets 404 on private archive preview
        $this->actingAs($other)
            ->get(route('student.archives.preview', $privateArchive))
            ->assertNotFound();

        // Admin can preview restricted archive while it is UnderReview during moderation
        $noDownloadPublic->update(['moderation_status' => ModerationStatus::UnderReview]);
        $this->actingAs($admin)
            ->get(route('student.archives.preview', $noDownloadPublic))
            ->assertOk();
    }
}
