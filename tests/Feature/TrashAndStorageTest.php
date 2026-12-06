<?php

namespace Tests\Feature;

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

class TrashAndStorageTest extends TestCase
{
    use RefreshDatabase;

    private function createActiveStudent(string $nim, int $quotaBytes = 524288000): User
    {
        $student = User::factory()->active()->create();

        StudentProfile::create([
            'user_id' => $student->id,
            'nim' => $nim,
            'study_program' => 'Teknik Informatika',
            'cohort_year' => 2024,
            'ktm_path' => "ktm/{$student->id}/ktm.jpg",
        ]);

        StorageQuota::create([
            'user_id' => $student->id,
            'quota_bytes' => $quotaBytes,
            'used_bytes' => 0,
        ]);

        return $student;
    }

    private function uploadSampleArchive(
        User $student,
        string $title,
        int $payloadBytes = 1024,
        ?Category $category = null,
    ): Archive {
        $category ??= Category::firstOrFail();
        $subject = Subject::firstOrFail();
        $semester = Semester::firstOrFail();

        $file = UploadedFile::fake()->createWithContent(
            strtolower(str_replace(' ', '-', $title)).'.pdf',
            '%PDF-1.4 '.str_repeat('X', max(1, $payloadBytes - 9)),
        );

        return $this->app->make(ArchiveService::class)->create($student, [
            'title' => $title,
            'category_id' => $category->id,
            'subject_id' => $subject->id,
            'semester_id' => $semester->id,
            'academic_year' => '2026/2027',
            'visibility' => 'private',
        ], $file);
    }

    public function test_trash_lists_only_owners_soft_deleted_archives_and_restore_preserves_quota(): void
    {
        $this->seed();
        Storage::fake('local');

        $owner = $this->createActiveStudent('2404001');
        $other = $this->createActiveStudent('2404002');
        $service = $this->app->make(ArchiveService::class);

        $activeArchive = $this->uploadSampleArchive($owner, 'Arsip Aktif Pemilik', 2000);
        $trashedArchive = $this->uploadSampleArchive($owner, 'Arsip Sampah Pemilik', 3000);
        $otherTrashed = $this->uploadSampleArchive($other, 'Arsip Sampah Orang Lain', 4000);

        $service->moveToTrash($trashedArchive, $owner);
        $service->moveToTrash($otherTrashed, $other);

        $quotaBeforeRestore = $owner->storageQuota()->firstOrFail()->used_bytes;

        // Trash page shows only owner's trashed archive
        $this->actingAs($owner)
            ->get(route('student.trash.index'))
            ->assertOk()
            ->assertSee('Arsip Sampah Pemilik')
            ->assertSee('Tersisa 30 hari')
            ->assertDontSee('Arsip Aktif Pemilik')
            ->assertDontSee('Arsip Sampah Orang Lain');

        // Restore archive -> deleted_at null, quota unchanged, file intact, activity logged
        $this->actingAs($owner)
            ->post(route('student.trash.restore', $trashedArchive))
            ->assertRedirect(route('student.trash.index'));

        $this->assertDatabaseHas('archives', [
            'id' => $trashedArchive->id,
            'deleted_at' => null,
        ]);
        $this->assertSame($quotaBeforeRestore, $owner->storageQuota()->firstOrFail()->used_bytes);
        $this->storageDisk('local')->assertExists($trashedArchive->file_path);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $owner->id,
            'action' => 'archive.restored',
            'subject_id' => $trashedArchive->id,
        ]);

        // Restored archive appears back in Arsip Saya
        $this->actingAs($owner)
            ->get(route('student.archives.index'))
            ->assertOk()
            ->assertSee('Arsip Sampah Pemilik');

        $this->assertNotNull($activeArchive->uuid);
    }

    public function test_permanent_delete_removes_record_physical_file_and_reduces_quota_safely(): void
    {
        $this->seed();
        Storage::fake('local');

        $owner = $this->createActiveStudent('2404010');
        $service = $this->app->make(ArchiveService::class);

        $a1 = $this->uploadSampleArchive($owner, 'Arsip Tetap', 2000);
        $a2 = $this->uploadSampleArchive($owner, 'Arsip Hapus Permanen', 5000);

        $service->moveToTrash($a2, $owner);

        $this->actingAs($owner)
            ->delete(route('student.trash.force-delete', $a2))
            ->assertRedirect(route('student.trash.index'));

        $this->assertDatabaseMissing('archives', ['id' => $a2->id]);
        $this->storageDisk('local')->assertMissing($a2->file_path);
        $this->storageDisk('local')->assertExists($a1->file_path);

        $this->assertSame($a1->file_size_bytes, $owner->storageQuota()->firstOrFail()->used_bytes);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $owner->id,
            'action' => 'archive.permanently_deleted',
            'subject_id' => $a2->id,
        ]);

        // Verify used_bytes never becomes negative even if quota row had smaller used_bytes
        $a1->delete();
        $owner->storageQuota()->update(['used_bytes' => 10]);

        $this->actingAs($owner)
            ->delete(route('student.trash.force-delete', $a1))
            ->assertRedirect(route('student.trash.index'));

        $this->assertSame(0, $owner->storageQuota()->firstOrFail()->used_bytes);
    }

    public function test_trash_authorization_blocks_other_students_and_under_review_permanent_delete(): void
    {
        $this->seed();
        Storage::fake('local');

        $owner = $this->createActiveStudent('2404020');
        $intruder = $this->createActiveStudent('2404021');
        $service = $this->app->make(ArchiveService::class);

        $trashed = $this->uploadSampleArchive($owner, 'Arsip Sampah Rahasia', 2500);
        $service->moveToTrash($trashed, $owner);

        // Another student cannot restore or permanently delete
        $this->actingAs($intruder)
            ->post(route('student.trash.restore', $trashed))
            ->assertForbidden();

        $this->actingAs($intruder)
            ->delete(route('student.trash.force-delete', $trashed))
            ->assertForbidden();

        // Owner cannot permanently delete an archive locked under_review
        $trashed->update(['moderation_status' => ModerationStatus::UnderReview]);

        $this->actingAs($owner)
            ->delete(route('student.trash.force-delete', $trashed))
            ->assertForbidden();

        $this->assertSoftDeleted('archives', ['id' => $trashed->id]);
        $this->storageDisk('local')->assertExists($trashed->file_path);
    }

    public function test_empty_trash_deletes_all_deletable_items_and_skips_under_review(): void
    {
        $this->seed();
        Storage::fake('local');

        $owner = $this->createActiveStudent('2404030');
        $service = $this->app->make(ArchiveService::class);

        $a1 = $this->uploadSampleArchive($owner, 'Sampah Satu', 2000);
        $a2 = $this->uploadSampleArchive($owner, 'Sampah Dua', 3000);
        $locked = $this->uploadSampleArchive($owner, 'Sampah Terkunci', 4000);

        $service->moveToTrash($a1, $owner);
        $service->moveToTrash($a2, $owner);
        $service->moveToTrash($locked, $owner);
        $locked->update(['moderation_status' => ModerationStatus::UnderReview]);

        $this->actingAs($owner)
            ->delete(route('student.trash.empty'))
            ->assertRedirect(route('student.trash.index'));

        $this->assertDatabaseMissing('archives', ['id' => $a1->id]);
        $this->assertDatabaseMissing('archives', ['id' => $a2->id]);
        $this->storageDisk('local')->assertMissing($a1->file_path);
        $this->storageDisk('local')->assertMissing($a2->file_path);

        // Under-review archive must remain intact with its quota accounted for
        $this->assertSoftDeleted('archives', ['id' => $locked->id]);
        $this->storageDisk('local')->assertExists($locked->file_path);
        $this->assertSame($locked->file_size_bytes, $owner->storageQuota()->firstOrFail()->used_bytes);
    }

    public function test_purge_expired_trash_command_deletes_only_expired_non_under_review_archives(): void
    {
        $this->seed();
        Storage::fake('local');

        $owner = $this->createActiveStudent('2404040');
        $service = $this->app->make(ArchiveService::class);

        $expired = $this->uploadSampleArchive($owner, 'Arsip Kedaluwarsa 31 Hari', 5000);
        $recent = $this->uploadSampleArchive($owner, 'Arsip Sampah Baru 10 Hari', 3000);
        $expiredLocked = $this->uploadSampleArchive($owner, 'Arsip Kedaluwarsa Under Review', 4000);

        $service->moveToTrash($expired, $owner);
        $service->moveToTrash($recent, $owner);
        $service->moveToTrash($expiredLocked, $owner);

        // Backdate deleted_at timestamps
        Archive::withTrashed()->where('id', $expired->id)->update(['deleted_at' => now()->subDays(31)]);
        Archive::withTrashed()->where('id', $recent->id)->update(['deleted_at' => now()->subDays(10)]);
        Archive::withTrashed()->where('id', $expiredLocked->id)->update([
            'deleted_at' => now()->subDays(45),
            'moderation_status' => ModerationStatus::UnderReview->value,
        ]);

        $this->artisan('arsip:purge-trash')
            ->expectsOutputToContain('1 arsip kedaluwarsa')
            ->assertExitCode(0);

        // Expired archive purged cleanly with system log (user_id = null)
        $this->assertDatabaseMissing('archives', ['id' => $expired->id]);
        $this->storageDisk('local')->assertMissing($expired->file_path);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => null,
            'action' => 'archive.permanently_deleted',
            'subject_id' => $expired->id,
        ]);

        // Recent & under-review archives preserved
        $this->assertSoftDeleted('archives', ['id' => $recent->id]);
        $this->assertSoftDeleted('archives', ['id' => $expiredLocked->id]);
        $this->storageDisk('local')->assertExists($recent->file_path);
        $this->storageDisk('local')->assertExists($expiredLocked->file_path);

        $expectedRemainingUsed = $recent->file_size_bytes + $expiredLocked->file_size_bytes;
        $this->assertSame($expectedRemainingUsed, $owner->storageQuota()->firstOrFail()->used_bytes);
    }

    public function test_storage_detail_page_displays_quota_categories_trash_and_top_five_largest_files(): void
    {
        $this->seed();
        Storage::fake('local');

        $owner = $this->createActiveStudent('2404050');
        $service = $this->app->make(ArchiveService::class);

        $catTugas = Category::where('slug', 'tugas-kuliah')->firstOrFail();
        $catProject = Category::where('slug', 'project-source-code')->firstOrFail();

        // Create 6 active archives of distinct sizes + 1 trashed archive
        $this->uploadSampleArchive($owner, 'File Kecil 1', 1000, $catTugas);
        $this->uploadSampleArchive($owner, 'File Sedang 2', 2000, $catTugas);
        $this->uploadSampleArchive($owner, 'File Sedang 3', 3000, $catTugas);
        $this->uploadSampleArchive($owner, 'File Besar 4', 4000, $catProject);
        $this->uploadSampleArchive($owner, 'File Besar 5', 5000, $catProject);
        $this->uploadSampleArchive($owner, 'File Terbesar 6', 9000, $catProject);

        $trashed = $this->uploadSampleArchive($owner, 'File Di Sampah', 7000, $catTugas);
        $service->moveToTrash($trashed, $owner);

        $response = $this->actingAs($owner)
            ->get(route('student.storage.index'))
            ->assertOk()
            ->assertSee('Detail Storage')
            ->assertSee('Sampah (Trash)')
            ->assertSee('(1 file)')
            ->assertSeeInOrder([
                'File Terbesar 6',
                'File Besar 5',
                'File Besar 4',
                'File Sedang 3',
                'File Sedang 2',
            ])
            ->assertDontSee('File Kecil 1')
            ->assertDontSee('File Di Sampah');

        $response->assertViewHas('trash', fn (array $trash): bool => $trash['files_count'] === 1 && $trash['bytes'] === $trashed->file_size_bytes);
    }
}
