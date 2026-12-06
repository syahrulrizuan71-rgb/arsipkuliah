<?php

namespace Tests\Feature;

use App\Enums\ArchiveVisibility;
use App\Enums\ModerationStatus;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\ActivityLog;
use App\Models\Archive;
use App\Models\Category;
use App\Models\Favorite;
use App\Models\Report;
use App\Models\Semester;
use App\Models\StorageQuota;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class DatabaseFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_initial_seeders_populate_expected_data_idempotently(): void
    {
        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('categories', 6);
        $this->assertDatabaseCount('semesters', 9);
        $this->assertDatabaseCount('subjects', 5);
        $this->assertDatabaseCount('system_settings', 4);

        $admin = User::where('email', 'admin@arsipkuliah.test')->firstOrFail();
        $this->assertSame('Administrator ARSIPKULIAH', $admin->name);
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertSame(UserStatus::Active, $admin->status);
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->isActive());
        $this->assertTrue(Hash::check('password', $admin->password));

        $extensions = json_decode(
            SystemSetting::where('setting_key', 'allowed_extensions')->value('setting_value'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
        $this->assertCount(14, $extensions);
        $this->assertContains('pdf', $extensions);
        $this->assertContains('zip', $extensions);
        $this->assertContains('rar', $extensions);
    }

    public function test_models_relations_enum_casts_and_archive_uuid_work_correctly(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@arsipkuliah.test')->firstOrFail();
        $student = User::factory()->active()->create();
        $reporter = User::factory()->active()->create();

        $profile = StudentProfile::create([
            'user_id' => $student->id,
            'nim' => '2401001',
            'study_program' => 'Teknik Informatika',
            'cohort_year' => 2024,
            'ktm_path' => "ktm/{$student->id}/ktm.jpg",
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ]);

        $quota = StorageQuota::create([
            'user_id' => $student->id,
        ])->refresh();

        $this->assertSame(524288000, $quota->quota_bytes);
        $this->assertSame(0, $quota->used_bytes);
        $this->assertTrue($student->studentProfile->is($profile));
        $this->assertTrue($profile->verifier->is($admin));
        $this->assertTrue($admin->verifiedStudentProfiles->contains($profile));
        $this->assertTrue($student->storageQuota->is($quota));

        $category = Category::where('slug', 'tugas-kuliah')->firstOrFail();
        $subject = Subject::where('code', 'IF301')->firstOrFail();
        $semester = Semester::where('name', 'Semester 3')->firstOrFail();

        $archive = Archive::create([
            'user_id' => $student->id,
            'category_id' => $category->id,
            'subject_id' => $subject->id,
            'semester_id' => $semester->id,
            'academic_year' => '2026/2027',
            'title' => 'Tugas Pemrograman Web 1',
            'description' => 'Implementasi CRUD Laravel',
            'visibility' => ArchiveVisibility::Public,
            'allow_download' => true,
            'moderation_status' => ModerationStatus::Normal,
            'original_filename' => 'tugas-web.pdf',
            'stored_filename' => 'sample.pdf',
            'file_path' => "archives/{$student->id}/2026/sample.pdf",
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'file_size_bytes' => 102400,
        ])->refresh();

        $this->assertTrue(Str::isUuid($archive->uuid));
        $this->assertSame('uuid', $archive->getRouteKeyName());
        $this->assertSame(ArchiveVisibility::Public, $archive->visibility);
        $this->assertSame(ModerationStatus::Normal, $archive->moderation_status);
        $this->assertTrue($archive->allow_download);
        $this->assertSame('local', $archive->storage_disk);
        $this->assertSame(0, $archive->download_count);

        $this->assertTrue($archive->user->is($student));
        $this->assertTrue($archive->category->is($category));
        $this->assertTrue($archive->subject->is($subject));
        $this->assertTrue($archive->semester->is($semester));
        $this->assertTrue($student->archives->contains($archive));
        $this->assertTrue($category->archives->contains($archive));
        $this->assertTrue($subject->archives->contains($archive));
        $this->assertTrue($semester->archives->contains($archive));

        $favorite = Favorite::create([
            'user_id' => $reporter->id,
            'archive_id' => $archive->id,
        ]);

        $this->assertTrue($favorite->user->is($reporter));
        $this->assertTrue($favorite->archive->is($archive));
        $this->assertTrue($reporter->favoriteArchives->contains($archive));
        $this->assertTrue($archive->favoritedByUsers->contains($reporter));

        $report = Report::create([
            'archive_id' => $archive->id,
            'reporter_id' => $reporter->id,
            'reason_category' => 'wrong_info',
            'description' => 'Mata kuliah tidak sesuai',
            'handled_by' => $admin->id,
            'handled_at' => now(),
        ])->refresh();

        $this->assertSame(ReportStatus::Pending, $report->status);
        $this->assertTrue($report->archive->is($archive));
        $this->assertTrue($report->reporter->is($reporter));
        $this->assertTrue($report->handler->is($admin));
        $this->assertTrue($reporter->reports->contains($report));
        $this->assertTrue($admin->handledReports->contains($report));

        $log = ActivityLog::create([
            'user_id' => $student->id,
            'action' => 'archive.uploaded',
            'subject_type' => 'Archive',
            'subject_id' => $archive->id,
            'description' => 'Mengunggah arsip Tugas Pemrograman Web 1',
            'metadata' => ['file_size_bytes' => 102400, 'extension' => 'pdf'],
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
        ]);

        $this->assertNull(ActivityLog::UPDATED_AT);
        $this->assertSame(['file_size_bytes' => 102400, 'extension' => 'pdf'], $log->metadata);
        $this->assertTrue($log->user->is($student));

        $setting = SystemSetting::where('setting_key', 'default_quota_bytes')->firstOrFail();
        $setting->update(['updated_by' => $admin->id]);
        $this->assertTrue($setting->refresh()->updatedBy->is($admin));

        $archive->delete();
        $this->assertSoftDeleted('archives', ['id' => $archive->id]);
        $archive->restore();
        $this->assertDatabaseHas('archives', ['id' => $archive->id, 'deleted_at' => null]);
    }

    public function test_foreign_key_and_unique_constraints_are_enforced(): void
    {
        $this->seed();

        $owner = User::factory()->active()->create();
        $reporter = User::factory()->active()->create();
        $category = Category::firstOrFail();
        $subject = Subject::firstOrFail();
        $semester = Semester::firstOrFail();

        StudentProfile::create([
            'user_id' => $reporter->id,
            'nim' => '2401002',
            'study_program' => 'Sistem Informasi',
            'cohort_year' => 2024,
            'ktm_path' => "ktm/{$reporter->id}/ktm.jpg",
        ]);
        StorageQuota::create(['user_id' => $reporter->id]);

        $archive = Archive::create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
            'subject_id' => $subject->id,
            'semester_id' => $semester->id,
            'academic_year' => '2026/2027',
            'title' => 'Laporan Praktikum Basis Data',
            'original_filename' => 'laporan.pdf',
            'stored_filename' => 'laporan.pdf',
            'file_path' => "archives/{$owner->id}/2026/laporan.pdf",
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'file_size_bytes' => 204800,
        ]);

        Favorite::create([
            'user_id' => $reporter->id,
            'archive_id' => $archive->id,
        ]);

        $this->expectException(QueryException::class);
        try {
            Favorite::create([
                'user_id' => $reporter->id,
                'archive_id' => $archive->id,
            ]);
        } finally {
            // Verify RESTRICT on category deletion when referenced by archive
            $restricted = false;
            try {
                $category->delete();
            } catch (QueryException) {
                $restricted = true;
            }
            $this->assertTrue($restricted, 'Deleting category referenced by archives must be restricted.');

            // Verify SET NULL on reports.reporter_id & CASCADE on student_profiles/storage_quotas when reporter is deleted
            $report = Report::create([
                'archive_id' => $archive->id,
                'reporter_id' => $reporter->id,
                'reason_category' => 'spam',
            ]);
            $log = ActivityLog::create([
                'user_id' => $reporter->id,
                'action' => 'report.submitted',
                'description' => 'Melaporkan arsip publik',
            ]);

            $reporter->delete();

            $this->assertDatabaseMissing('student_profiles', ['user_id' => $reporter->id]);
            $this->assertDatabaseMissing('storage_quotas', ['user_id' => $reporter->id]);
            $this->assertDatabaseHas('reports', ['id' => $report->id, 'reporter_id' => null]);
            $this->assertDatabaseHas('activity_logs', ['id' => $log->id, 'user_id' => null]);

            // Verify CASCADE on reports when archive is force-deleted
            $archive->forceDelete();
            $this->assertDatabaseMissing('reports', ['id' => $report->id]);
        }
    }
}
