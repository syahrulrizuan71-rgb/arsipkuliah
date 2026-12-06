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
use App\Services\ActivityLogService;
use App\Services\ArchiveService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class ArchiveManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createActiveStudent(int $quotaBytes = 524288000, int $usedBytes = 0): User
    {
        $student = User::factory()->active()->create();

        StudentProfile::create([
            'user_id' => $student->id,
            'nim' => '240'.random_int(1000, 9999),
            'study_program' => 'Teknik Informatika',
            'cohort_year' => 2024,
            'ktm_path' => "ktm/{$student->id}/ktm.jpg",
        ]);

        StorageQuota::create([
            'user_id' => $student->id,
            'quota_bytes' => $quotaBytes,
            'used_bytes' => $usedBytes,
        ]);

        return $student;
    }

    public function test_student_can_upload_archive_with_master_and_custom_subject(): void
    {
        $this->seed();
        Storage::fake('local');

        $student = $this->createActiveStudent();
        $category = Category::where('slug', 'tugas-kuliah')->firstOrFail();
        $subject = Subject::where('code', 'IF301')->firstOrFail();
        $semester = Semester::where('name', 'Semester 5')->firstOrFail();

        $pdfFile = UploadedFile::fake()->createWithContent('tugas-web.pdf', '%PDF-1.4 '.str_repeat('A', 2048));

        // 1. Upload with master subject
        $this->actingAs($student)
            ->post(route('student.archives.store'), [
                'title' => 'Tugas Pemrograman Web',
                'description' => 'CRUD Laravel lengkap',
                'category_id' => $category->id,
                'subject_id' => $subject->id,
                'semester_id' => $semester->id,
                'academic_year' => '2026/2027',
                'visibility' => ArchiveVisibility::Private->value,
                'allow_download' => '1',
                'file' => $pdfFile,
            ])
            ->assertRedirect(route('student.archives.index'));

        $archive = Archive::where('title', 'Tugas Pemrograman Web')->firstOrFail();
        $year = now()->format('Y');

        $this->assertSame($subject->id, $archive->subject_id);
        $this->assertNull($archive->custom_subject_name);
        $this->assertSame("archives/{$student->id}/{$year}/{$archive->uuid}.pdf", $archive->file_path);
        $this->storageDisk('local')->assertExists($archive->file_path);

        $quota = $student->storageQuota()->firstOrFail();
        $this->assertSame($archive->file_size_bytes, $quota->used_bytes);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $student->id,
            'action' => 'archive.uploaded',
            'subject_id' => $archive->id,
        ]);

        // 2. Upload with manual custom subject ("other")
        $txtFile = UploadedFile::fake()->createWithContent('catatan.txt', 'Catatan kuliah pilihan AI');

        $this->actingAs($student)
            ->post(route('student.archives.store'), [
                'title' => 'Ringkasan Kecerdasan Buatan',
                'category_id' => $category->id,
                'subject_id' => 'other',
                'custom_subject_name' => 'Kecerdasan Buatan Terapan',
                'semester_id' => $semester->id,
                'academic_year' => '2026/2027',
                'visibility' => ArchiveVisibility::Public->value,
                'allow_download' => '0',
                'file' => $txtFile,
            ])
            ->assertRedirect(route('student.archives.index'));

        $customArchive = Archive::where('title', 'Ringkasan Kecerdasan Buatan')->firstOrFail();
        $this->assertNull($customArchive->subject_id);
        $this->assertSame('Kecerdasan Buatan Terapan', $customArchive->custom_subject_name);
        $this->assertSame(ArchiveVisibility::Public, $customArchive->visibility);
        $this->assertFalse($customArchive->allow_download);

        $quota->refresh();
        $this->assertSame($archive->file_size_bytes + $customArchive->file_size_bytes, $quota->used_bytes);
    }

    public function test_upload_rejects_oversized_forbidden_and_spoofed_files(): void
    {
        $this->seed();
        Storage::fake('local');

        $student = $this->createActiveStudent();
        $category = Category::firstOrFail();
        $subject = Subject::firstOrFail();
        $semester = Semester::firstOrFail();

        $basePayload = [
            'title' => 'Uji Validasi File',
            'category_id' => $category->id,
            'subject_id' => $subject->id,
            'semester_id' => $semester->id,
            'academic_year' => '2026/2027',
            'visibility' => 'private',
        ];

        // Over 25 MB
        $this->actingAs($student)
            ->post(route('student.archives.store'), array_merge($basePayload, [
                'file' => UploadedFile::fake()->create('huge.pdf', 26000, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('file');

        // Forbidden .php extension
        $this->actingAs($student)
            ->post(route('student.archives.store'), array_merge($basePayload, [
                'file' => UploadedFile::fake()->createWithContent('shell.php', '<?php echo "hi"; ?>'),
            ]))
            ->assertSessionHasErrors('file');

        // Forbidden .html extension
        $this->actingAs($student)
            ->post(route('student.archives.store'), array_merge($basePayload, [
                'file' => UploadedFile::fake()->createWithContent('page.html', '<html><body>xss</body></html>'),
            ]))
            ->assertSessionHasErrors('file');

        // Forbidden .exe extension
        $this->actingAs($student)
            ->post(route('student.archives.store'), array_merge($basePayload, [
                'file' => UploadedFile::fake()->create('app.exe', 100, 'application/x-msdownload'),
            ]))
            ->assertSessionHasErrors('file');

        // Spoofed PHP payload renamed to .pdf
        $this->actingAs($student)
            ->post(route('student.archives.store'), array_merge($basePayload, [
                'file' => UploadedFile::fake()->createWithContent('fake.pdf', '<?php echo "disguised php payload"; ?>'),
            ]))
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('archives', 0);
        $this->assertSame([], Storage::disk('local')->allFiles("archives/{$student->id}"));
    }

    public function test_upload_rejects_when_quota_exceeded_without_leaving_orphan_files(): void
    {
        $this->seed();
        Storage::fake('local');

        // Only 1000 bytes remaining
        $student = $this->createActiveStudent(quotaBytes: 2000, usedBytes: 1000);
        $category = Category::firstOrFail();
        $subject = Subject::firstOrFail();
        $semester = Semester::firstOrFail();

        $file = UploadedFile::fake()->createWithContent('too-big-for-quota.pdf', '%PDF-1.4 '.str_repeat('X', 3000));

        $this->actingAs($student)
            ->post(route('student.archives.store'), [
                'title' => 'Melebihi Kuota',
                'category_id' => $category->id,
                'subject_id' => $subject->id,
                'semester_id' => $semester->id,
                'academic_year' => '2026/2027',
                'visibility' => 'private',
                'file' => $file,
            ])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('archives', 0);
        $this->assertSame(1000, $student->storageQuota()->firstOrFail()->used_bytes);
        $this->assertSame([], Storage::disk('local')->allFiles("archives/{$student->id}"));
    }

    public function test_upload_deletes_physical_file_if_database_transaction_fails(): void
    {
        $this->seed();
        Storage::fake('local');

        $student = $this->createActiveStudent();
        $category = Category::firstOrFail();
        $subject = Subject::firstOrFail();
        $semester = Semester::firstOrFail();

        $failingLog = Mockery::mock(ActivityLogService::class);
        $failingLog->shouldReceive('record')->once()->andThrow(new RuntimeException('Simulated DB failure'));
        $this->app->instance(ActivityLogService::class, $failingLog);

        $archiveService = $this->app->make(ArchiveService::class);
        $file = UploadedFile::fake()->createWithContent('rollback.pdf', '%PDF-1.4 content');

        $threw = false;
        try {
            $archiveService->create($student, [
                'title' => 'Rollback Test',
                'category_id' => $category->id,
                'subject_id' => $subject->id,
                'semester_id' => $semester->id,
                'academic_year' => '2026/2027',
                'visibility' => 'private',
            ], $file);
        } catch (RuntimeException) {
            $threw = true;
        }

        $this->assertTrue($threw);
        $this->assertDatabaseCount('archives', 0);
        $this->assertSame(0, $student->storageQuota()->firstOrFail()->used_bytes);
        $this->assertSame([], Storage::disk('local')->allFiles("archives/{$student->id}"));
    }

    public function test_owner_can_edit_metadata_unless_archive_is_under_review(): void
    {
        $this->seed();
        Storage::fake('local');

        $student = $this->createActiveStudent();
        $category = Category::firstOrFail();
        $subject = Subject::firstOrFail();
        $semester = Semester::firstOrFail();

        $archive = $this->app->make(ArchiveService::class)->create(
            $student,
            [
                'title' => 'Judul Awal',
                'category_id' => $category->id,
                'subject_id' => $subject->id,
                'semester_id' => $semester->id,
                'academic_year' => '2026/2027',
                'visibility' => 'private',
            ],
            UploadedFile::fake()->createWithContent('awal.pdf', '%PDF-1.4 awal'),
        );

        // Edit metadata & switch visibility private -> public + switch subject to custom
        $this->actingAs($student)
            ->put(route('student.archives.update', $archive), [
                'title' => 'Judul Diperbarui',
                'description' => 'Deskripsi baru',
                'category_id' => $category->id,
                'subject_id' => 'other',
                'custom_subject_name' => 'Keamanan Siber',
                'semester_id' => $semester->id,
                'academic_year' => '2026/2027',
                'visibility' => 'public',
                'allow_download' => '1',
            ])
            ->assertRedirect(route('student.archives.show', $archive));

        $archive->refresh();
        $this->assertSame('Judul Diperbarui', $archive->title);
        $this->assertNull($archive->subject_id);
        $this->assertSame('Keamanan Siber', $archive->custom_subject_name);
        $this->assertSame(ArchiveVisibility::Public, $archive->visibility);
        $this->assertDatabaseHas('activity_logs', ['action' => 'archive.updated', 'subject_id' => $archive->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'archive.visibility_changed', 'subject_id' => $archive->id]);

        // Lock under_review -> editing & deleting must be forbidden
        $archive->update(['moderation_status' => ModerationStatus::UnderReview]);

        $this->actingAs($student)
            ->put(route('student.archives.update', $archive), [
                'title' => 'Harus Ditolak',
                'category_id' => $category->id,
                'subject_id' => $subject->id,
                'semester_id' => $semester->id,
                'academic_year' => '2026/2027',
                'visibility' => 'private',
            ])
            ->assertForbidden();

        $this->actingAs($student)
            ->delete(route('student.archives.destroy', $archive))
            ->assertForbidden();
    }

    public function test_replace_file_calculates_delta_accurately_and_enforces_quota(): void
    {
        $this->seed();
        Storage::fake('local');

        // Quota = 5000 bytes
        $student = $this->createActiveStudent(quotaBytes: 5000, usedBytes: 0);
        $category = Category::firstOrFail();
        $subject = Subject::firstOrFail();
        $semester = Semester::firstOrFail();

        $initialFile = UploadedFile::fake()->createWithContent('v1.pdf', '%PDF-1.4 '.str_repeat('A', 2000));
        $archive = $this->app->make(ArchiveService::class)->create(
            $student,
            [
                'title' => 'Makalah Sistem Operasi',
                'category_id' => $category->id,
                'subject_id' => $subject->id,
                'semester_id' => $semester->id,
                'academic_year' => '2026/2027',
                'visibility' => 'private',
            ],
            $initialFile,
        );

        $v1Path = $archive->file_path;
        $v1Size = $archive->file_size_bytes;
        $this->assertSame($v1Size, $student->storageQuota()->firstOrFail()->used_bytes);

        // 1. Replace with larger file within quota (+1500 bytes -> ~3509 bytes <= 5000)
        $v2File = UploadedFile::fake()->createWithContent('v2.pdf', '%PDF-1.4 '.str_repeat('B', 3500));
        $this->actingAs($student)
            ->put(route('student.archives.replace-file', $archive), [
                'file' => $v2File,
            ])
            ->assertRedirect(route('student.archives.edit', $archive));

        $archive->refresh();
        $v2Path = $archive->file_path;
        $v2Size = $archive->file_size_bytes;

        $this->assertNotSame($v1Path, $v2Path);
        $this->storageDisk('local')->assertMissing($v1Path);
        $this->storageDisk('local')->assertExists($v2Path);
        $this->assertSame($v2Size, $student->storageQuota()->firstOrFail()->used_bytes);
        $this->assertDatabaseHas('activity_logs', ['action' => 'archive.file_replaced', 'subject_id' => $archive->id]);

        // 2. Replace with oversized file exceeding quota (6000 bytes > 5000 quota) -> must fail, v2 untouched, no orphan
        $tooBigFile = UploadedFile::fake()->createWithContent('v3-huge.pdf', '%PDF-1.4 '.str_repeat('C', 6000));
        $this->actingAs($student)
            ->put(route('student.archives.replace-file', $archive), [
                'file' => $tooBigFile,
            ])
            ->assertSessionHasErrors('file');

        $archive->refresh();
        $this->assertSame($v2Path, $archive->file_path);
        $this->assertSame($v2Size, $student->storageQuota()->firstOrFail()->used_bytes);
        $this->storageDisk('local')->assertExists($v2Path);
        $this->assertCount(1, Storage::disk('local')->allFiles("archives/{$student->id}"));

        // 3. Replace with smaller file (500 bytes) -> quota decreases cleanly
        $v4File = UploadedFile::fake()->createWithContent('v4-ringkas.pdf', '%PDF-1.4 '.str_repeat('D', 500));
        $this->actingAs($student)
            ->put(route('student.archives.replace-file', $archive), [
                'file' => $v4File,
            ])
            ->assertRedirect(route('student.archives.edit', $archive));

        $archive->refresh();
        $this->storageDisk('local')->assertMissing($v2Path);
        $this->storageDisk('local')->assertExists($archive->file_path);
        $this->assertSame($archive->file_size_bytes, $student->storageQuota()->firstOrFail()->used_bytes);
    }

    public function test_moving_archive_to_trash_soft_deletes_without_reducing_quota_or_deleting_file(): void
    {
        $this->seed();
        Storage::fake('local');

        $student = $this->createActiveStudent();
        $category = Category::firstOrFail();
        $subject = Subject::firstOrFail();
        $semester = Semester::firstOrFail();

        $archive = $this->app->make(ArchiveService::class)->create(
            $student,
            [
                'title' => 'Arsip Akan Dihapus',
                'category_id' => $category->id,
                'subject_id' => $subject->id,
                'semester_id' => $semester->id,
                'academic_year' => '2026/2027',
                'visibility' => 'private',
            ],
            UploadedFile::fake()->createWithContent('hapus.pdf', '%PDF-1.4 konten'),
        );

        $sizeBefore = $student->storageQuota()->firstOrFail()->used_bytes;

        $this->actingAs($student)
            ->delete(route('student.archives.destroy', $archive))
            ->assertRedirect(route('student.archives.index'));

        $this->assertSoftDeleted('archives', ['id' => $archive->id]);
        $this->assertSame($sizeBefore, $student->storageQuota()->firstOrFail()->used_bytes);
        $this->storageDisk('local')->assertExists($archive->file_path);
        $this->assertDatabaseHas('activity_logs', ['action' => 'archive.trashed', 'subject_id' => $archive->id]);
    }
}
