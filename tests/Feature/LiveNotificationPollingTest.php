<?php

namespace Tests\Feature;

use App\Enums\ArchiveVisibility;
use App\Enums\UserStatus;
use App\Models\Archive;
use App\Models\Category;
use App\Models\Semester;
use App\Models\StorageQuota;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\User;
use App\Services\ArchiveService;
use App\Services\ModerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LiveNotificationPollingTest extends TestCase
{
    use RefreshDatabase;

    private function createStudent(string $nim, UserStatus $status = UserStatus::Active): User
    {
        $student = User::factory()->create([
            'status' => $status,
        ]);

        StudentProfile::create([
            'user_id' => $student->id,
            'nim' => $nim,
            'study_program' => 'Teknik Informatika',
            'cohort_year' => 2025,
            'ktm_path' => "ktm/{$student->id}/ktm.jpg",
        ]);

        StorageQuota::create([
            'user_id' => $student->id,
            'quota_bytes' => 524288000,
            'used_bytes' => 0,
        ]);

        return $student;
    }

    private function uploadPublicArchive(User $owner, string $title): Archive
    {
        $file = UploadedFile::fake()->createWithContent('modul.pdf', '%PDF-1.4 content');

        return $this->app->make(ArchiveService::class)->create($owner, [
            'title' => $title,
            'category_id' => Category::firstOrFail()->id,
            'subject_id' => Subject::firstOrFail()->id,
            'semester_id' => Semester::firstOrFail()->id,
            'academic_year' => '2026/2027',
            'visibility' => ArchiveVisibility::Public->value,
            'allow_download' => true,
        ], $file);
    }

    public function test_notification_polling_endpoints_enforce_authentication_and_roles(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@arsipkuliah.test')->firstOrFail();
        $student = $this->createStudent('2501001');

        $this->get(route('admin.notifications.summary'))->assertRedirect(route('login'));
        $this->get(route('student.notifications.summary'))->assertRedirect(route('login'));

        $this->actingAs($student)
            ->getJson(route('admin.notifications.summary'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->getJson(route('student.notifications.summary'))
            ->assertForbidden();
    }

    public function test_admin_and_student_notification_polling_endpoints_reflect_real_time_queue_changes(): void
    {
        $this->seed();
        Storage::fake('local');

        $admin = User::where('email', 'admin@arsipkuliah.test')->firstOrFail();
        $owner = $this->createStudent('2502001', UserStatus::Active);
        $reporter = $this->createStudent('2502002', UserStatus::Active);
        $archive = $this->uploadPublicArchive($owner, 'Materi Pengantar Jaringan');

        // Baseline: 0 pending verifications, 0 pending reports
        $this->actingAs($admin)
            ->getJson(route('admin.notifications.summary'))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJson([
                'pending_verifications' => 0,
                'pending_reports' => 0,
                'total' => 0,
            ]);

        // New pending registration + new archive report immediately show up in Admin polling endpoint
        $pendingStudent = $this->createStudent('2502003', UserStatus::Pending);

        $report = $this->app->make(ModerationService::class)->submitReport($reporter, $archive, [
            'reason_category' => 'spam',
            'description' => 'File tidak relevan dengan mata kuliah.',
        ]);

        $this->actingAs($admin)
            ->getJson(route('admin.notifications.summary'))
            ->assertOk()
            ->assertJson([
                'pending_verifications' => 1,
                'pending_reports' => 1,
                'total' => 2,
            ]);

        // Archive owner sees archive under review in Student polling endpoint
        $this->actingAs($owner)
            ->getJson(route('student.notifications.summary'))
            ->assertOk()
            ->assertJsonPath('moderated_archives_count', 1)
            ->assertJsonPath('moderated_archives.0.title', 'Materi Pengantar Jaringan')
            ->assertJsonPath('moderated_archives.0.status_label', 'Arsip Ditinjau Admin');

        // Admin approves student verification & unpublishes archive
        $this->actingAs($admin)
            ->post(route('admin.verifications.approve', $pendingStudent->studentProfile))
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('admin.reports.moderate', $report), [
                'decision' => 'unpublish',
                'admin_note' => 'Materi tidak relevan dengan kurikulum aktif.',
            ])
            ->assertRedirect();

        // Admin polling queue drops cleanly back to 0
        $this->actingAs($admin)
            ->getJson(route('admin.notifications.summary'))
            ->assertOk()
            ->assertJson([
                'pending_verifications' => 0,
                'pending_reports' => 0,
                'total' => 0,
            ]);

        // Owner sees Unpublished status & note; Reporter sees polite reply
        $this->actingAs($owner)
            ->getJson(route('student.notifications.summary'))
            ->assertOk()
            ->assertJsonPath('moderated_archives.0.is_unpublished', true)
            ->assertJsonPath('moderated_archives.0.moderation_note', 'Materi tidak relevan dengan kurikulum aktif.');

        $this->actingAs($reporter)
            ->getJson(route('student.notifications.summary'))
            ->assertOk()
            ->assertJsonPath('unread_replies_count', 1)
            ->assertJsonPath('total', 1);

        // Visiting Laporan Saya acknowledges replies -> polling returns 0 unread replies
        $this->actingAs($reporter)
            ->get(route('student.settings', ['tab' => 'reports']))
            ->assertOk();

        $this->actingAs($reporter)
            ->getJson(route('student.notifications.summary'))
            ->assertOk()
            ->assertJson([
                'unread_replies_count' => 0,
                'total' => 0,
            ]);
    }
}
