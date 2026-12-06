<?php

namespace Tests\Feature;

use App\Enums\ArchiveVisibility;
use App\Enums\ModerationStatus;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Archive;
use App\Models\Category;
use App\Models\Report;
use App\Models\Semester;
use App\Models\StorageQuota;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FullLifecycleAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_cross_role_lifecycle_from_registration_to_permanent_delete(): void
    {
        $this->seed();
        Storage::fake('local');

        $admin = User::where('email', 'admin@arsipkuliah.test')->firstOrFail();
        $category = Category::firstOrFail();
        $subject = Subject::firstOrFail();
        $semester = Semester::firstOrFail();

        // 1. AC-01 & AC-02: Student A registers with unique NIM & KTM -> pending, blocked from app routes
        $this->post(route('register.store'), [
            'name' => 'Mahasiswa Alpha',
            'email' => 'alpha@arsipkuliah.test',
            'nim' => '2409001',
            'study_program' => 'Teknik Informatika',
            'cohort_year' => 2024,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'ktm' => UploadedFile::fake()->image('ktm-alpha.jpg', 800, 500),
        ])->assertRedirect(route('verification.notice'));

        $studentA = User::where('email', 'alpha@arsipkuliah.test')->firstOrFail();
        $profileA = $studentA->studentProfile()->firstOrFail();

        $this->assertSame(UserStatus::Pending, $studentA->status);
        $this->storageDisk('local')->assertExists($profileA->ktm_path);

        $this->actingAs($studentA)->get(route('student.dashboard'))->assertRedirect(route('verification.notice'));
        $this->actingAs($studentA)->get(route('student.public-archives.index'))->assertRedirect(route('verification.notice'));

        // 2. AC-03 & AC-06: Admin inspects KTM securely & approves -> 500 MB quota with 0 used_bytes
        $this->actingAs($admin)
            ->get(route('admin.students.ktm', $profileA))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($admin)
            ->post(route('admin.verifications.approve', $profileA))
            ->assertRedirect(route('admin.verifications.index', ['status' => 'pending']));

        $studentA->refresh();
        $this->assertSame(UserStatus::Active, $studentA->status);
        $this->assertDatabaseHas('storage_quotas', [
            'user_id' => $studentA->id,
            'quota_bytes' => 524288000,
            'used_bytes' => 0,
        ]);

        // Create active Student B for cross-student checks
        $studentB = User::factory()->active()->create([
            'name' => 'Mahasiswa Beta',
            'email' => 'beta@arsipkuliah.test',
            'password' => Hash::make('password123'),
        ]);
        StudentProfile::create([
            'user_id' => $studentB->id,
            'nim' => '2409002',
            'study_program' => 'Sistem Informasi',
            'cohort_year' => 2024,
            'ktm_path' => "ktm/{$studentB->id}/ktm.jpg",
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ]);
        StorageQuota::create([
            'user_id' => $studentB->id,
            'quota_bytes' => 524288000,
            'used_bytes' => 0,
        ]);

        // 3. AC-04, AC-05, AC-07, AC-08, AC-15: Student A logs in by NIM, uploads Private & Public, replaces file
        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'identifier' => '2409001',
            'password' => 'password123',
        ])->assertRedirect(route('student.dashboard'));

        $privateContentV1 = "%PDF-1.4\nPrivate note version 1";
        $publicContent = "%PDF-1.4\nPublic lecture module for STMIK IN Pekanbaru";

        $this->actingAs($studentA)->post(route('student.archives.store'), [
            'title' => 'Catatan Pribadi Alpha',
            'category_id' => $category->id,
            'subject_id' => 'other',
            'custom_subject_name' => 'Keamanan Jaringan Lanjut',
            'semester_id' => $semester->id,
            'academic_year' => '2026/2027',
            'visibility' => ArchiveVisibility::Private->value,
            'allow_download' => true,
            'file' => UploadedFile::fake()->createWithContent('catatan-alpha.pdf', $privateContentV1),
        ])->assertRedirect(route('student.archives.index'));

        $this->actingAs($studentA)->post(route('student.archives.store'), [
            'title' => 'Modul Kuliah Publik Alpha',
            'category_id' => $category->id,
            'subject_id' => $subject->id,
            'semester_id' => $semester->id,
            'academic_year' => '2026/2027',
            'visibility' => ArchiveVisibility::Public->value,
            'allow_download' => true,
            'file' => UploadedFile::fake()->createWithContent('modul-publik-alpha.pdf', $publicContent),
        ])->assertRedirect(route('student.archives.index'));

        $privateArchive = Archive::where('title', 'Catatan Pribadi Alpha')->firstOrFail();
        $publicArchive = Archive::where('title', 'Modul Kuliah Publik Alpha')->firstOrFail();

        $this->assertSame('Keamanan Jaringan Lanjut', $privateArchive->custom_subject_name);

        // Owner downloads private archive; Student B & Admin receive 404 (Anti-IDOR & Admin Privacy D06)
        $this->actingAs($studentA)->get(route('student.archives.download', $privateArchive))->assertOk();
        $this->actingAs($studentB)->get(route('student.archives.show', $privateArchive))->assertNotFound();
        $this->actingAs($studentB)->get(route('student.archives.download', $privateArchive))->assertNotFound();
        $this->actingAs($admin)->get(route('student.archives.show', $privateArchive))->assertNotFound();
        $this->actingAs($admin)->get(route('student.archives.download', $privateArchive))->assertNotFound();

        // Replace private archive file -> quota delta updates & old file deleted
        $oldPrivatePath = $privateArchive->file_path;
        $privateContentV2 = "%PDF-1.4\nPrivate note version 2 with significantly more content for delta verification.";
        $this->actingAs($studentA)->put(route('student.archives.replace-file', $privateArchive), [
            'file' => UploadedFile::fake()->createWithContent('catatan-alpha-v2.pdf', $privateContentV2),
        ])->assertRedirect();

        $privateArchive->refresh();
        $studentA->storageQuota->refresh();
        $this->storageDisk('local')->assertMissing($oldPrivatePath);
        $this->storageDisk('local')->assertExists($privateArchive->file_path);
        $this->assertSame(
            $privateArchive->file_size_bytes + $publicArchive->file_size_bytes,
            $studentA->storageQuota->used_bytes,
        );

        // 4. AC-10, AC-11, AC-13, AC-18, AC-19: Guest Share Link -> intended redirect after Student B login -> Catalog, Download, Favorite
        $this->post(route('logout'));
        $shareUrl = route('student.archives.show', $publicArchive);

        $this->get($shareUrl)->assertRedirect(route('login'));

        $this->post(route('login.store'), [
            'identifier' => $studentB->email,
            'password' => 'password123',
        ])->assertRedirect($shareUrl);

        $this->actingAs($studentB)
            ->get(route('student.public-archives.index', ['q' => 'Modul Kuliah', 'category_id' => $category->id]))
            ->assertOk()
            ->assertSee('Modul Kuliah Publik Alpha');

        $this->actingAs($studentB)->get(route('student.archives.download', $publicArchive))->assertOk();
        $this->actingAs($studentB)->postJson(route('student.archives.favorite.toggle', $publicArchive))
            ->assertOk()
            ->assertJson(['favorited' => true]);

        $this->actingAs($studentB)
            ->get(route('student.favorites.index'))
            ->assertOk()
            ->assertSee('Modul Kuliah Publik Alpha');

        // Turn off allow_download -> Student B can view metadata but download is 403
        $this->actingAs($studentA)->put(route('student.archives.update', $publicArchive), [
            'title' => $publicArchive->title,
            'category_id' => $category->id,
            'subject_id' => $subject->id,
            'semester_id' => $semester->id,
            'academic_year' => '2026/2027',
            'visibility' => ArchiveVisibility::Public->value,
            'allow_download' => false,
        ])->assertRedirect();

        $this->actingAs($studentB)->get($shareUrl)->assertOk();
        $this->actingAs($studentB)->get(route('student.archives.download', $publicArchive))->assertForbidden();

        // 5. AC-12: Switch Public -> Private instantly revokes Catalog, Favorites, and Share Link; switching back restores same UUID
        $this->actingAs($studentA)->put(route('student.archives.update', $publicArchive), [
            'title' => $publicArchive->title,
            'category_id' => $category->id,
            'subject_id' => $subject->id,
            'semester_id' => $semester->id,
            'academic_year' => '2026/2027',
            'visibility' => ArchiveVisibility::Private->value,
            'allow_download' => true,
        ])->assertRedirect();

        $this->actingAs($studentB)->get(route('student.public-archives.index'))->assertDontSee('Modul Kuliah Publik Alpha');
        $this->actingAs($studentB)->get(route('student.favorites.index'))->assertDontSee('Modul Kuliah Publik Alpha');
        $this->actingAs($studentB)->get($shareUrl)->assertNotFound();

        // Restore back to Public -> same UUID works again
        $this->actingAs($studentA)->put(route('student.archives.update', $publicArchive), [
            'title' => $publicArchive->title,
            'category_id' => $category->id,
            'subject_id' => $subject->id,
            'semester_id' => $semester->id,
            'academic_year' => '2026/2027',
            'visibility' => ArchiveVisibility::Public->value,
            'allow_download' => true,
        ])->assertRedirect();

        $this->actingAs($studentB)->get($shareUrl)->assertOk();

        // 6. AC-20 & AC-21: Student B reports -> under_review locks owner -> Admin reviews & Unpublishes
        $this->actingAs($studentB)->post(route('student.archives.report', $publicArchive), [
            'reason_category' => 'plagiarism',
            'description' => 'Konten melanggar ketentuan karya ilmiah.',
        ])->assertRedirect();

        $publicArchive->refresh();
        $report = Report::where('archive_id', $publicArchive->id)->firstOrFail();

        $this->assertSame(ModerationStatus::UnderReview, $publicArchive->moderation_status);
        $this->actingAs($studentA)->delete(route('student.archives.destroy', $publicArchive))->assertForbidden();

        // Admin can download while under_review, then unpublishes
        $this->actingAs($admin)->get(route('student.archives.download', $publicArchive))->assertOk();

        $this->actingAs($admin)->post(route('admin.reports.moderate', $report), [
            'decision' => 'unpublish',
            'admin_note' => 'Ditarik dari katalog publik karena melanggar aturan plagiarisme.',
        ])->assertRedirect(route('admin.reports.index', ['status' => ReportStatus::Pending->value]));

        $publicArchive->refresh();
        $this->assertSame(ArchiveVisibility::Private, $publicArchive->visibility);
        $this->assertSame(ModerationStatus::Unpublished, $publicArchive->moderation_status);
        $this->actingAs($studentB)->get(route('student.public-archives.index'))->assertDontSee('Modul Kuliah Publik Alpha');
        $this->actingAs($studentB)->get(route('student.favorites.index'))->assertDontSee('Modul Kuliah Publik Alpha');
        $this->actingAs($admin)->get(route('student.archives.download', $publicArchive))->assertNotFound();

        // 7. AC-17: Trash (quota unchanged) -> Restore (quota unchanged) -> Permanent Delete (file gone & quota reduced)
        $quotaBeforeTrash = $studentA->storageQuota->fresh()->used_bytes;
        $publicFilePath = $publicArchive->file_path;

        $this->actingAs($studentA)->delete(route('student.archives.destroy', $publicArchive))->assertRedirect();
        $this->assertSoftDeleted('archives', ['id' => $publicArchive->id]);
        $this->assertSame($quotaBeforeTrash, $studentA->storageQuota->fresh()->used_bytes);
        $this->storageDisk('local')->assertExists($publicFilePath);

        $this->actingAs($studentA)->post(route('student.trash.restore', $publicArchive))->assertRedirect();
        $this->assertNull($publicArchive->fresh()->deleted_at);
        $this->assertSame($quotaBeforeTrash, $studentA->storageQuota->fresh()->used_bytes);

        $this->actingAs($studentA)->delete(route('student.archives.destroy', $publicArchive))->assertRedirect();
        $this->actingAs($studentA)->delete(route('student.trash.force-delete', $publicArchive))->assertRedirect();

        $this->assertDatabaseMissing('archives', ['id' => $publicArchive->id]);
        $this->storageDisk('local')->assertMissing($publicFilePath);
        $this->assertSame($privateArchive->file_size_bytes, $studentA->storageQuota->fresh()->used_bytes);
    }

    public function test_security_headers_and_custom_error_pages_render_cleanly_without_leaking_internals(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@arsipkuliah.test')->firstOrFail();
        $student = User::factory()->active()->create();

        // Security headers on public & authenticated routes
        foreach ([route('home'), route('login')] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        }

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Custom 403 page when student hits admin route
        $this->actingAs($student)
            ->get(route('admin.dashboard'))
            ->assertForbidden()
            ->assertSee('Akses Ditolak')
            ->assertSee('Kode Error 403')
            ->assertDontSee('Stack trace');

        // Custom 404 page on nonexistent route
        $this->get('/halaman-tidak-ditemukan-arsipkuliah')
            ->assertNotFound()
            ->assertSee('Halaman atau Arsip Tidak Ditemukan')
            ->assertSee('Kode Error 404')
            ->assertDontSee('Stack trace');

        // All 5 custom error templates render cleanly without sensitive details
        foreach (['403', '404', '419', '429', '500'] as $code) {
            $html = view("errors.{$code}")->render();

            $this->assertStringContainsString("Kode Error {$code}", $html);
            $this->assertStringNotContainsString('SQLSTATE', $html);
            $this->assertStringNotContainsString('Stack trace', $html);
        }
    }

    public function test_demo_seeder_runs_idempotently_and_is_isolated_from_default_database_seeder(): void
    {
        Storage::fake('local');

        // Default DatabaseSeeder must NOT create demo students or demo archives
        $this->seed();
        $this->assertSame(0, User::where('role', UserRole::Student->value)->count());
        $this->assertSame(0, Archive::count());

        // First run of standalone DemoSeeder
        $this->seed(DemoSeeder::class);

        $this->assertSame(3, User::where('role', UserRole::Student->value)->count());
        $this->assertSame(2, User::where('role', UserRole::Student->value)->where('status', UserStatus::Active->value)->count());
        $this->assertSame(1, User::where('role', UserRole::Student->value)->where('status', UserStatus::Pending->value)->count());
        $this->assertSame(5, Archive::count());

        $archives = Archive::all();
        foreach ($archives as $archive) {
            $this->storageDisk('local')->assertExists($archive->file_path);
        }

        $alya = User::where('email', 'alya.mahasiswa@arsipkuliah.test')->firstOrFail();
        $expectedAlyaBytes = (int) Archive::where('user_id', $alya->id)->sum('file_size_bytes');
        $this->assertGreaterThan(0, $expectedAlyaBytes);
        $this->assertSame($expectedAlyaBytes, $alya->storageQuota->used_bytes);

        // Second run must be completely idempotent (no duplicates, no quota inflation)
        $this->seed(DemoSeeder::class);

        $this->assertSame(3, User::where('role', UserRole::Student->value)->count());
        $this->assertSame(5, Archive::count());
        $this->assertSame($expectedAlyaBytes, $alya->storageQuota->fresh()->used_bytes);
    }
}
