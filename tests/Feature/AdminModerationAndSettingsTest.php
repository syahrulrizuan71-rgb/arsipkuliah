<?php

namespace Tests\Feature;

use App\Enums\ArchiveVisibility;
use App\Enums\ModerationStatus;
use App\Enums\ReportStatus;
use App\Models\ActivityLog;
use App\Models\Archive;
use App\Models\Category;
use App\Models\Semester;
use App\Models\StorageQuota;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\ArchiveService;
use App\Services\FavoriteService;
use App\Services\ModerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminModerationAndSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function createActiveStudent(string $nim, string $name = 'Mahasiswa'): User
    {
        $student = User::factory()->active()->create([
            'name' => $name,
            'email' => "mhs{$nim}@arsipkuliah.test",
        ]);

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
        bool $allowDownload = true,
    ): Archive {
        $file = UploadedFile::fake()->createWithContent(
            strtolower(str_replace(' ', '-', $title)).'.pdf',
            '%PDF-1.4 sample document',
        );

        return $this->app->make(ArchiveService::class)->create($owner, [
            'title' => $title,
            'category_id' => Category::firstOrFail()->id,
            'subject_id' => Subject::firstOrFail()->id,
            'semester_id' => Semester::firstOrFail()->id,
            'academic_year' => '2026/2027',
            'visibility' => $visibility->value,
            'allow_download' => $allowDownload,
        ], $file);
    }

    public function test_admin_cannot_view_or_download_unreported_private_student_archive(): void
    {
        $this->seed();
        Storage::fake('local');

        $admin = User::where('email', 'admin@arsipkuliah.test')->firstOrFail();
        $student = $this->createActiveStudent('2407001', 'Pemilik Privat');

        $privateArchive = $this->uploadArchive($student, 'Catatan Pribadi Rahasia', ArchiveVisibility::Private);
        $noDownloadPublicArchive = $this->uploadArchive($student, 'Modul Publik Baca Saja', ArchiveVisibility::Public, false);

        // Admin MUST receive 404 on student's private archive
        $this->actingAs($admin)->get(route('student.archives.show', $privateArchive))->assertNotFound();
        $this->actingAs($admin)->get(route('student.archives.download', $privateArchive))->assertNotFound();

        // Admin also cannot bypass allow_download=false on a normal (non-reported) public archive
        $this->actingAs($admin)->get(route('student.archives.download', $noDownloadPublicArchive))->assertForbidden();
    }

    public function test_admin_can_download_under_review_archive_and_dismiss_report(): void
    {
        $this->seed();
        Storage::fake('local');

        $admin = User::where('email', 'admin@arsipkuliah.test')->firstOrFail();
        $owner = $this->createActiveStudent('2407101', 'Pemilik Arsip');
        $reporter = $this->createActiveStudent('2407102', 'Pelapor Satu');

        // Even with allow_download = false, reporting opens temporary moderation download access for Admin
        $archive = $this->uploadArchive($owner, 'Ringkasan Basis Data', ArchiveVisibility::Public, false);

        $report = $this->app->make(ModerationService::class)->submitReport($reporter, $archive, [
            'reason_category' => 'wrong_info',
            'description' => 'Sepertinya salah bab.',
        ]);

        // Admin views report list and report detail
        $this->actingAs($admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('Ringkasan Basis Data')
            ->assertSee('Informasi Keliru');

        $this->actingAs($admin)
            ->get(route('admin.reports.show', $report))
            ->assertOk()
            ->assertSee('Unduh File untuk Tinjauan');

        // Admin can download archive while moderation_status = under_review
        $this->actingAs($admin)
            ->get(route('student.archives.download', $archive))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Admin dismisses report
        $this->actingAs($admin)
            ->post(route('admin.reports.moderate', $report), [
                'decision' => 'dismiss',
                'admin_note' => 'Materi sudah sesuai silabus mata kuliah.',
            ])
            ->assertRedirect(route('admin.reports.index', ['status' => ReportStatus::Pending->value]))
            ->assertSessionHas('success');

        $report->refresh();
        $archive->refresh();

        $this->assertSame(ReportStatus::Dismissed, $report->status);
        $this->assertSame($admin->id, $report->handled_by);
        $this->assertNotNull($report->handled_at);
        $this->assertSame('Materi sudah sesuai silabus mata kuliah.', $report->admin_note);
        $this->assertSame(ModerationStatus::Normal, $archive->moderation_status);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'report.dismissed',
            'subject_id' => $report->id,
        ]);

        // Reporter sees unread notification badge on Pengaturan sidebar before opening Laporan Saya
        $this->actingAs($reporter)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('1 balasan laporan baru');

        // Reporter sees Admin decision and response note in Settings -> Laporan Saya (and clears badge)
        $this->actingAs($reporter)
            ->get(route('student.settings', ['tab' => 'reports']))
            ->assertOk()
            ->assertSee('Ringkasan Basis Data')
            ->assertSee('Laporan Ditolak')
            ->assertSee('Materi sudah sesuai silabus mata kuliah.');

        // Unread notification badge is cleared after visiting Laporan Saya
        $this->actingAs($reporter)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertDontSee('balasan laporan baru');

        // Owner (not reporter) does NOT see reporter's report under their Laporan Saya
        $this->actingAs($owner)
            ->get(route('student.settings', ['tab' => 'reports']))
            ->assertOk()
            ->assertDontSee('Materi sudah sesuai silabus mata kuliah.');

        // After returning to normal, special moderation download override closes (allow_download=false -> 403)
        $this->actingAs($admin)->get(route('student.archives.download', $archive))->assertForbidden();

        $this->actingAs($owner)
            ->put(route('student.archives.update', $archive), [
                'title' => 'Ringkasan Basis Data Revisi',
                'category_id' => $archive->category_id,
                'subject_id' => $archive->subject_id,
                'semester_id' => $archive->semester_id,
                'academic_year' => '2026/2027',
                'visibility' => ArchiveVisibility::Public->value,
                'allow_download' => true,
            ])
            ->assertRedirect();

        $this->assertSame('Ringkasan Basis Data Revisi', $archive->fresh()->title);
    }

    public function test_admin_can_unpublish_reported_archive_requiring_note_and_closing_access(): void
    {
        $this->seed();
        Storage::fake('local');

        $admin = User::where('email', 'admin@arsipkuliah.test')->firstOrFail();
        $owner = $this->createActiveStudent('2407201', 'Pemilik Bermasalah');
        $reporterOne = $this->createActiveStudent('2407202', 'Pelapor Pertama');
        $reporterTwo = $this->createActiveStudent('2407203', 'Pelapor Kedua');
        $fan = $this->createActiveStudent('2407204', 'Mahasiswa Favorit');

        $archive = $this->uploadArchive($owner, 'Bocoran Soal Terlarang', ArchiveVisibility::Public);

        // Fan favorites the public archive
        $this->app->make(FavoriteService::class)->toggle($fan, $archive);

        // Two reporters report the same archive
        $moderation = $this->app->make(ModerationService::class);
        $reportOne = $moderation->submitReport($reporterOne, $archive, [
            'reason_category' => 'inappropriate',
            'description' => 'Melanggar aturan ujian.',
        ]);
        $reportTwo = $moderation->submitReport($reporterTwo, $archive, [
            'reason_category' => 'plagiarism',
            'description' => 'Konten terlarang.',
        ]);

        // Unpublish without admin_note MUST fail validation
        $this->actingAs($admin)
            ->post(route('admin.reports.moderate', $reportOne), [
                'decision' => 'unpublish',
                'admin_note' => '',
            ])
            ->assertSessionHasErrors('admin_note');

        // Unpublish with valid admin_note
        $this->actingAs($admin)
            ->post(route('admin.reports.moderate', $reportOne), [
                'decision' => 'unpublish',
                'admin_note' => 'Konten melanggar ketentuan akademik STMIK IN Pekanbaru.',
            ])
            ->assertRedirect(route('admin.reports.index', ['status' => ReportStatus::Pending->value]))
            ->assertSessionHas('success');

        $archive->refresh();
        $reportOne->refresh();
        $reportTwo->refresh();

        $this->assertSame(ArchiveVisibility::Private, $archive->visibility);
        $this->assertSame(ModerationStatus::Unpublished, $archive->moderation_status);
        $this->assertSame('Konten melanggar ketentuan akademik STMIK IN Pekanbaru.', $archive->moderation_note);

        // Both pending reports on that archive are resolved as action_taken
        $this->assertSame(ReportStatus::ActionTaken, $reportOne->status);
        $this->assertSame(ReportStatus::ActionTaken, $reportTwo->status);
        $this->assertSame($admin->id, $reportOne->handled_by);
        $this->assertSame($admin->id, $reportTwo->handled_by);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'archive.unpublished',
            'subject_id' => $archive->id,
        ]);

        // Hidden from Public Catalog and from other student's Favorites
        $this->actingAs($fan)
            ->get(route('student.public-archives.index'))
            ->assertOk()
            ->assertDontSee('Bocoran Soal Terlarang');

        $this->actingAs($fan)
            ->get(route('student.favorites.index'))
            ->assertOk()
            ->assertDontSee('Bocoran Soal Terlarang');

        // Admin download & view access is now revoked (404)
        $this->actingAs($admin)->get(route('student.archives.show', $archive))->assertNotFound();
        $this->actingAs($admin)->get(route('student.archives.download', $archive))->assertNotFound();

        // Owner still retains access, sees pure moderation reason without reporter thank-you text
        $this->actingAs($owner)
            ->get(route('student.archives.show', $archive))
            ->assertOk()
            ->assertSee('Konten melanggar ketentuan akademik STMIK IN Pekanbaru.')
            ->assertDontSee('Terima kasih atas laporan Anda.');

        // Reporter sees polite automatic follow-up template with reason, without archive link (since unpublished)
        $expectedReporterNote = 'Terima kasih atas laporan Anda. Arsip telah ditindaklanjuti (ditarik dari Katalog Publik) oleh Administrator dengan alasan: Konten melanggar ketentuan akademik STMIK IN Pekanbaru.';

        $this->assertSame($expectedReporterNote, $reportOne->admin_note);
        $this->assertSame($expectedReporterNote, $reportTwo->admin_note);

        $this->actingAs($reporterOne)
            ->get(route('student.settings', ['tab' => 'reports']))
            ->assertOk()
            ->assertSee('Tindakan Diambil')
            ->assertSee($expectedReporterNote)
            ->assertSee('(tidak lagi publik)')
            ->assertDontSee(route('student.archives.show', $archive));

        // Attempting to re-moderate already resolved report returns error
        $this->actingAs($admin)
            ->post(route('admin.reports.moderate', $reportOne), [
                'decision' => 'dismiss',
            ])
            ->assertRedirect(route('admin.reports.show', $reportOne))
            ->assertSessionHas('error');
    }

    public function test_admin_can_filter_audit_logs_and_update_system_settings_blocking_dangerous_extensions(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@arsipkuliah.test')->firstOrFail();

        // Create distinct audit log records for filtering verification
        $oldLog = ActivityLog::create([
            'user_id' => $admin->id,
            'action' => 'quota.updated',
            'description' => 'Penyesuaian kuota khusus bulan lalu',
            'ip_address' => '127.0.0.1',
            'created_at' => now()->subDays(10),
        ]);

        $todayLog = ActivityLog::create([
            'user_id' => null,
            'action' => 'trash.auto_purged',
            'description' => 'Pembersihan otomatis arsip kedaluwarsa hari ini',
            'ip_address' => null,
            'created_at' => now(),
        ]);

        // Audit Log filters: by action and by search + date range
        $this->actingAs($admin)
            ->get(route('admin.audit-logs.index', [
                'action' => 'trash.auto_purged',
                'date_from' => now()->format('Y-m-d'),
                'date_to' => now()->format('Y-m-d'),
            ]))
            ->assertOk()
            ->assertSee($todayLog->description)
            ->assertSee('Sistem Otomatis')
            ->assertDontSee($oldLog->description);

        $this->actingAs($admin)
            ->get(route('admin.audit-logs.index', ['q' => 'Penyesuaian kuota']))
            ->assertOk()
            ->assertSee($oldLog->description)
            ->assertDontSee($todayLog->description);

        // Mid-string substring must NOT match under prefix search
        $this->actingAs($admin)
            ->get(route('admin.audit-logs.index', ['q' => 'bulan lalu']))
            ->assertOk()
            ->assertDontSee($oldLog->description);

        // Dangerous extensions MUST be rejected
        foreach (['pdf, php', 'pdf, phtml', 'pdf, html', 'pdf, js', 'pdf, exe', 'pdf, sh', 'pdf, svg'] as $dangerousInput) {
            $this->actingAs($admin)
                ->put(route('admin.settings.update'), [
                    'default_quota_mb' => 500,
                    'max_file_size_mb' => 25,
                    'trash_retention_days' => 30,
                    'allowed_extensions' => $dangerousInput,
                ])
                ->assertSessionHasErrors('allowed_extensions');
        }

        // Valid update saves bytes, retention days, JSON extensions, updated_by, and audit log
        $this->actingAs($admin)
            ->put(route('admin.settings.update'), [
                'default_quota_mb' => 750,
                'max_file_size_mb' => 30,
                'trash_retention_days' => 45,
                'allowed_extensions' => 'pdf, .DOCX, png, zip, pdf',
            ])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('success');

        $this->assertSame((string) (750 * 1024 * 1024), SystemSetting::where('setting_key', 'default_quota_bytes')->value('setting_value'));
        $this->assertSame((string) (30 * 1024 * 1024), SystemSetting::where('setting_key', 'max_file_size_bytes')->value('setting_value'));
        $this->assertSame('45', SystemSetting::where('setting_key', 'trash_retention_days')->value('setting_value'));
        $this->assertSame('["pdf","docx","png","zip"]', SystemSetting::where('setting_key', 'allowed_extensions')->value('setting_value'));
        $this->assertSame($admin->id, SystemSetting::where('setting_key', 'allowed_extensions')->value('updated_by'));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'system_setting.updated',
        ]);

        // Settings page renders new values cleanly
        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('750')
            ->assertSee('45')
            ->assertSee('.docx');
    }

    public function test_landing_login_register_and_upload_modal_reflect_updated_system_settings(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@arsipkuliah.test')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), [
                'default_quota_mb' => 750,
                'max_file_size_mb' => 30,
                'trash_retention_days' => 30,
                'allowed_extensions' => 'pdf, docx, zip',
            ])
            ->assertRedirect(route('admin.settings.index'));

        $this->post('/logout');

        $this->get('/')
            ->assertOk()
            ->assertSee('Kuota 750 MB / Akun')
            ->assertSee('hingga 30 MB per file');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('kuota 750 MB per akun')
            ->assertSee('Lupa password?');

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('kuota 750 MB');

        $student = $this->createActiveStudent('2407501', 'Mahasiswa Limit Baru');

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Maks 30 MB');
    }
}
