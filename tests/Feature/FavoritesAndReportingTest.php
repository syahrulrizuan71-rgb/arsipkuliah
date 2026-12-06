<?php

namespace Tests\Feature;

use App\Enums\ArchiveVisibility;
use App\Enums\ModerationStatus;
use App\Enums\ReportStatus;
use App\Enums\UserStatus;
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

class FavoritesAndReportingTest extends TestCase
{
    use RefreshDatabase;

    private function createActiveStudent(string $nim): User
    {
        $student = User::factory()->active()->create();

        StudentProfile::create([
            'user_id' => $student->id,
            'nim' => $nim,
            'study_program' => 'Sistem Informasi',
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
        ArchiveVisibility $visibility = ArchiveVisibility::Public,
    ): Archive {
        $file = UploadedFile::fake()->createWithContent(
            strtolower(str_replace(' ', '-', $title)).'.pdf',
            '%PDF-1.4 sample content',
        );

        return $this->app->make(ArchiveService::class)->create($owner, [
            'title' => $title,
            'category_id' => Category::firstOrFail()->id,
            'subject_id' => Subject::firstOrFail()->id,
            'semester_id' => Semester::firstOrFail()->id,
            'academic_year' => '2026/2027',
            'visibility' => $visibility->value,
            'allow_download' => true,
        ], $file);
    }

    public function test_student_can_toggle_favorites_and_inaccessible_archives_hide_automatically(): void
    {
        $this->seed();
        Storage::fake('local');

        $owner = $this->createActiveStudent('2405101');
        $viewer = $this->createActiveStudent('2405102');

        $ownPrivate = $this->uploadArchive($viewer, 'Catatan Privat Sendiri', ArchiveVisibility::Private);
        $otherPrivate = $this->uploadArchive($owner, 'Arsip Privat Orang Lain', ArchiveVisibility::Private);
        $otherPublicTrash = $this->uploadArchive($owner, 'Publik Masuk Sampah', ArchiveVisibility::Public);
        $otherPublicUnpublished = $this->uploadArchive($owner, 'Publik Diunpublish', ArchiveVisibility::Public);
        $otherPublicActive = $this->uploadArchive($owner, 'Publik Aktif Normal', ArchiveVisibility::Public);

        // Favorite own private archive (JSON)
        $this->actingAs($viewer)
            ->postJson(route('student.archives.favorite.toggle', $ownPrivate))
            ->assertOk()
            ->assertJson(['favorited' => true]);

        // Favorite other students' public archives
        $this->actingAs($viewer)->post(route('student.archives.favorite.toggle', $otherPublicTrash))->assertRedirect();
        $this->actingAs($viewer)->post(route('student.archives.favorite.toggle', $otherPublicUnpublished))->assertRedirect();
        $this->actingAs($viewer)->post(route('student.archives.favorite.toggle', $otherPublicActive))->assertRedirect();

        // Denied favoriting other student's private archive
        $this->actingAs($viewer)
            ->post(route('student.archives.favorite.toggle', $otherPrivate))
            ->assertNotFound();

        // Trigger status changes: Trash, Unpublished
        $otherPublicTrash->delete();
        $otherPublicUnpublished->update(['moderation_status' => ModerationStatus::Unpublished]);

        // Favorites page shows own private + active public, hides trashed & unpublished
        $this->actingAs($viewer)
            ->get(route('student.favorites.index'))
            ->assertOk()
            ->assertSee('Catatan Privat Sendiri')
            ->assertSee('Publik Aktif Normal')
            ->assertDontSee('Publik Masuk Sampah')
            ->assertDontSee('Publik Diunpublish');

        // Deactivate owner -> remaining public archive by owner also hides automatically
        $owner->update(['status' => UserStatus::Inactive]);

        $this->actingAs($viewer)
            ->get(route('student.favorites.index'))
            ->assertOk()
            ->assertSee('Catatan Privat Sendiri')
            ->assertDontSee('Publik Aktif Normal');

        // Unfavorite own private archive via JSON
        $this->actingAs($viewer)
            ->postJson(route('student.archives.favorite.toggle', $ownPrivate))
            ->assertOk()
            ->assertJson(['favorited' => false]);

        $this->assertDatabaseMissing('favorites', [
            'user_id' => $viewer->id,
            'archive_id' => $ownPrivate->id,
        ]);
    }

    public function test_reporting_public_archive_locks_it_under_review_and_blocks_owner_mutations(): void
    {
        $this->seed();
        Storage::fake('local');

        $owner = $this->createActiveStudent('2405201');
        $reporter = $this->createActiveStudent('2405202');

        $publicArchive = $this->uploadArchive($owner, 'Arsip Dilaporkan', ArchiveVisibility::Public);

        // Submit report
        $this->actingAs($reporter)
            ->post(route('student.archives.report', $publicArchive), [
                'reason_category' => 'plagiarism',
                'description' => 'Indikasi menyalin tugas orang lain.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('reports', [
            'archive_id' => $publicArchive->id,
            'reporter_id' => $reporter->id,
            'reason_category' => 'plagiarism',
            'status' => ReportStatus::Pending->value,
        ]);

        $publicArchive->refresh();
        $this->assertSame(ModerationStatus::UnderReview, $publicArchive->moderation_status);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $reporter->id,
            'action' => 'archive.reported',
            'subject_id' => $publicArchive->id,
        ]);

        // Owner is now locked from updating metadata (making private), replacing file, or deleting
        $this->actingAs($owner)
            ->put(route('student.archives.update', $publicArchive), [
                'title' => 'Coba Ubah Ke Privat',
                'category_id' => $publicArchive->category_id,
                'subject_id' => $publicArchive->subject_id,
                'semester_id' => $publicArchive->semester_id,
                'academic_year' => '2026/2027',
                'visibility' => ArchiveVisibility::Private->value,
            ])
            ->assertForbidden();

        $this->actingAs($owner)
            ->delete(route('student.archives.destroy', $publicArchive))
            ->assertForbidden();

        // Duplicate pending report by same reporter is blocked cleanly
        $this->actingAs($reporter)
            ->post(route('student.archives.report', $publicArchive), [
                'reason_category' => 'spam',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseCount('reports', 1);
    }

    public function test_reporting_rejects_self_report_private_archive_and_missing_other_description(): void
    {
        $this->seed();
        Storage::fake('local');

        $owner = $this->createActiveStudent('2405301');
        $other = $this->createActiveStudent('2405302');

        $publicArchive = $this->uploadArchive($owner, 'Arsip Publik Milik Sendiri', ArchiveVisibility::Public);
        $privateArchive = $this->uploadArchive($owner, 'Arsip Privat Milik Owner', ArchiveVisibility::Private);

        // Cannot report own archive
        $this->actingAs($owner)
            ->post(route('student.archives.report', $publicArchive), [
                'reason_category' => 'spam',
            ])
            ->assertForbidden();

        // Cannot report someone else's private archive
        $this->actingAs($other)
            ->post(route('student.archives.report', $privateArchive), [
                'reason_category' => 'spam',
            ])
            ->assertNotFound();

        // Choosing "other" without description fails validation
        $this->actingAs($other)
            ->post(route('student.archives.report', $publicArchive), [
                'reason_category' => 'other',
                'description' => '',
            ])
            ->assertSessionHasErrors('description');

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_reporting_blocks_profanity_in_description_and_allows_clean_academic_text(): void
    {
        $this->seed();
        Storage::fake('local');

        $owner = $this->createActiveStudent('2405401');
        $reporter = $this->createActiveStudent('2405402');

        $publicArchive = $this->uploadArchive($owner, 'Arsip Uji Etika Laporan', ArchiveVisibility::Public);

        // Offensive wording (standard + leetspeak) is rejected by backend validation
        $this->actingAs($reporter)
            ->post(route('student.archives.report', $publicArchive), [
                'reason_category' => 'inappropriate',
                'description' => 'File tidak jelas dasar b@ngs4t anj1ng!',
                '_form' => 'report_archive',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('description');

        $this->assertDatabaseCount('reports', 0);
        $this->assertSame(ModerationStatus::Normal, $publicArchive->fresh()->moderation_status);

        // Polite report containing benign substrings ("masuk", "kasus", "sesuai") succeeds
        $this->actingAs($reporter)
            ->post(route('student.archives.report', $publicArchive), [
                'reason_category' => 'wrong_info',
                'description' => 'Isi file masuk kategori keliru, kasus di halaman 4 tidak sesuai asumsi kelas.',
                '_form' => 'report_archive',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('reports', [
            'archive_id' => $publicArchive->id,
            'reporter_id' => $reporter->id,
            'reason_category' => 'wrong_info',
        ]);
    }
}
