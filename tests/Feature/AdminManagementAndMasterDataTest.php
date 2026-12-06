<?php

namespace Tests\Feature;

use App\Enums\ArchiveVisibility;
use App\Enums\ModerationStatus;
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

class AdminManagementAndMasterDataTest extends TestCase
{
    use RefreshDatabase;

    private function createActiveStudent(string $nim, string $name = 'Mahasiswa Uji'): User
    {
        $student = User::factory()->active()->create([
            'name' => $name,
            'email' => "mhs{$nim}@arsipkuliah.test",
            'password' => bcrypt('password123'),
        ]);

        StudentProfile::create([
            'user_id' => $student->id,
            'nim' => $nim,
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
        ArchiveVisibility $visibility = ArchiveVisibility::Public,
        ?Category $category = null,
        ?Subject $subject = null,
        ?Semester $semester = null,
        string $content = '%PDF-1.4 sample content',
    ): Archive {
        $file = UploadedFile::fake()->createWithContent(
            strtolower(str_replace(' ', '-', $title)).'.pdf',
            $content,
        );

        return $this->app->make(ArchiveService::class)->create($owner, [
            'title' => $title,
            'category_id' => ($category ?? Category::firstOrFail())->id,
            'subject_id' => ($subject ?? Subject::firstOrFail())->id,
            'semester_id' => ($semester ?? Semester::firstOrFail())->id,
            'academic_year' => '2026/2027',
            'visibility' => $visibility->value,
            'allow_download' => true,
        ], $file);
    }

    public function test_regular_student_cannot_access_any_phase_6_admin_routes(): void
    {
        $this->seed();

        $student = $this->createActiveStudent('2406001');
        $otherStudent = $this->createActiveStudent('2406002');

        $this->actingAs($student)->get(route('admin.students.index'))->assertForbidden();
        $this->actingAs($student)->get(route('admin.students.show', $otherStudent))->assertForbidden();
        $this->actingAs($student)->patch(route('admin.students.status', $otherStudent), ['status' => 'inactive'])->assertForbidden();
        $this->actingAs($student)->patch(route('admin.students.quota', $otherStudent), ['quota_mb' => 200])->assertForbidden();
        $this->actingAs($student)->get(route('admin.master-data.index'))->assertForbidden();
        $this->actingAs($student)->post(route('admin.master-data.categories.store'), ['name' => 'Ilegal'])->assertForbidden();
        $this->actingAs($student)->get(route('admin.reports.index'))->assertForbidden();
        $this->actingAs($student)->get(route('admin.audit-logs.index'))->assertForbidden();
        $this->actingAs($student)->get(route('admin.settings.index'))->assertForbidden();
        $this->actingAs($student)->put(route('admin.settings.update'), [
            'default_quota_mb' => 500,
            'max_file_size_mb' => 25,
            'trash_retention_days' => 30,
            'allowed_extensions' => 'pdf',
        ])->assertForbidden();
    }

    public function test_admin_can_deactivate_and_reactivate_student_affecting_login_and_public_catalog(): void
    {
        $this->seed();
        Storage::fake('local');

        $admin = User::where('email', 'admin@arsipkuliah.test')->firstOrFail();
        $owner = $this->createActiveStudent('2406101', 'Rina Mahasiswa');
        $viewer = $this->createActiveStudent('2406102', 'Budi Penonton');

        $this->uploadArchive($owner, 'Modul Algoritma Publik', ArchiveVisibility::Public);
        $this->uploadArchive($owner, 'Catatan Rahasia Privat', ArchiveVisibility::Private);

        // Before deactivation: public archive visible to viewer, admin detail hides private title
        $this->actingAs($viewer)
            ->get(route('student.public-archives.index'))
            ->assertOk()
            ->assertSee('Modul Algoritma Publik');

        $this->actingAs($admin)
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertSee('Rina Mahasiswa')
            ->assertSee('2406101');

        $this->actingAs($admin)
            ->get(route('admin.students.show', $owner))
            ->assertOk()
            ->assertSee('Rina Mahasiswa')
            ->assertDontSee('Catatan Rahasia Privat');

        // Admin deactivates owner
        $this->actingAs($admin)
            ->patch(route('admin.students.status', $owner), ['status' => 'inactive'])
            ->assertRedirect(route('admin.students.show', $owner))
            ->assertSessionHas('success');

        $owner->refresh();
        $this->assertSame(UserStatus::Inactive, $owner->status);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'user.status_changed',
            'subject_id' => $owner->id,
        ]);

        // Deactivated student's public archive disappears from Public Catalog
        $this->actingAs($viewer)
            ->get(route('student.public-archives.index'))
            ->assertOk()
            ->assertDontSee('Modul Algoritma Publik');

        // Deactivated student is kicked out by active middleware when accessing dashboard
        $this->actingAs($owner)
            ->get(route('student.dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();

        // Deactivated student cannot log in again
        $this->post(route('login.store'), [
            'identifier' => $owner->email,
            'password' => 'password123',
        ])->assertSessionHasErrors('identifier');

        $this->assertGuest();

        // Admin reactivates owner
        $this->actingAs($admin)
            ->patch(route('admin.students.status', $owner), ['status' => 'active'])
            ->assertRedirect(route('admin.students.show', $owner))
            ->assertSessionHas('success');

        $owner->refresh();
        $this->assertSame(UserStatus::Active, $owner->status);

        // Public archive reappears in Public Catalog
        $this->actingAs($viewer)
            ->get(route('student.public-archives.index'))
            ->assertOk()
            ->assertSee('Modul Algoritma Publik');
    }

    public function test_admin_lowering_quota_below_usage_preserves_archives_and_blocks_new_uploads(): void
    {
        $this->seed();
        Storage::fake('local');

        $admin = User::where('email', 'admin@arsipkuliah.test')->firstOrFail();
        $student = $this->createActiveStudent('2406201', 'Sari Kuota');

        // Upload an 11 MB PDF file so used_bytes exceeds 10 MB minimum quota setting
        $largePdfContent = "%PDF-1.4\n".str_repeat('A', 11 * 1024 * 1024);
        $existingArchive = $this->uploadArchive(
            owner: $student,
            title: 'Skripsi Besar',
            visibility: ArchiveVisibility::Private,
            content: $largePdfContent,
        );

        $student->storageQuota->refresh();
        $this->assertGreaterThan(10 * 1024 * 1024, $student->storageQuota->used_bytes);

        // Admin lowers quota to 10 MB (below current 11 MB usage)
        $this->actingAs($admin)
            ->patch(route('admin.students.quota', $student), ['quota_mb' => 10])
            ->assertRedirect(route('admin.students.show', $student))
            ->assertSessionHas('success');

        $student->storageQuota->refresh();
        $this->assertSame(10 * 1024 * 1024, $student->storageQuota->quota_bytes);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'quota.updated',
            'subject_type' => 'StorageQuota',
            'subject_id' => $student->storageQuota->id,
        ]);

        // Existing archive and physical file MUST NOT be deleted
        $this->assertDatabaseHas('archives', ['id' => $existingArchive->id, 'deleted_at' => null]);
        $this->storageDisk('local')->assertExists($existingArchive->file_path);

        // Student is blocked from uploading a new file while over quota
        $newFile = UploadedFile::fake()->createWithContent('tambahan.pdf', '%PDF-1.4 extra file');

        $this->actingAs($student)
            ->post(route('student.archives.store'), [
                'title' => 'Arsip Baru Saat Over Quota',
                'category_id' => Category::firstOrFail()->id,
                'subject_id' => Subject::firstOrFail()->id,
                'semester_id' => Semester::firstOrFail()->id,
                'academic_year' => '2026/2027',
                'visibility' => ArchiveVisibility::Private->value,
                'allow_download' => true,
                'file' => $newFile,
            ])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseMissing('archives', ['title' => 'Arsip Baru Saat Over Quota']);

        // Admin increases quota to 50 MB -> upload now succeeds
        $this->actingAs($admin)
            ->patch(route('admin.students.quota', $student), ['quota_mb' => 50])
            ->assertRedirect(route('admin.students.show', $student));

        $this->actingAs($student)
            ->post(route('student.archives.store'), [
                'title' => 'Arsip Baru Setelah Naik Kuota',
                'category_id' => Category::firstOrFail()->id,
                'subject_id' => Subject::firstOrFail()->id,
                'semester_id' => Semester::firstOrFail()->id,
                'academic_year' => '2026/2027',
                'visibility' => ArchiveVisibility::Private->value,
                'allow_download' => true,
                'file' => UploadedFile::fake()->createWithContent('tambahan2.pdf', '%PDF-1.4 extra file 2'),
            ])
            ->assertRedirect(route('student.archives.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('archives', ['title' => 'Arsip Baru Setelah Naik Kuota']);
    }

    public function test_admin_can_crud_master_data_and_delete_is_blocked_when_in_use_including_trashed(): void
    {
        $this->seed();
        Storage::fake('local');

        $admin = User::where('email', 'admin@arsipkuliah.test')->firstOrFail();
        $student = $this->createActiveStudent('2406301');

        // 1. Category CRUD + RESTRICT protection (even when archive is trashed)
        $this->actingAs($admin)
            ->post(route('admin.master-data.categories.store'), [
                'name' => 'Jurnal Penelitian',
                'icon' => 'book',
                'sort_order' => 10,
            ])
            ->assertRedirect(route('admin.master-data.index', ['tab' => 'categories']))
            ->assertSessionHas('success');

        $category = Category::where('name', 'Jurnal Penelitian')->firstOrFail();
        $this->assertSame('jurnal-penelitian', $category->slug);

        $this->actingAs($admin)
            ->put(route('admin.master-data.categories.update', $category), [
                'name' => 'Jurnal Ilmiah',
                'icon' => 'book-open',
                'sort_order' => 11,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.master-data.index', ['tab' => 'categories']));

        $category->refresh();
        $this->assertSame('Jurnal Ilmiah', $category->name);
        $this->assertSame('jurnal-ilmiah', $category->slug);

        $this->actingAs($admin)
            ->patch(route('admin.master-data.categories.toggle', $category))
            ->assertRedirect(route('admin.master-data.index', ['tab' => 'categories']));

        $this->assertFalse($category->fresh()->is_active);

        // Attach archive and move it to Trash -> delete MUST still fail gracefully (RESTRICT)
        $subject = Subject::create([
            'code' => 'IF-999',
            'name' => 'Komputasi Awan',
            'study_program' => 'Teknik Informatika',
            'is_active' => true,
        ]);
        $semester = Semester::create([
            'name' => 'Semester Uji 10',
            'order_number' => 99,
            'is_active' => true,
        ]);

        $archive = $this->uploadArchive(
            owner: $student,
            title: 'Paper Komputasi Awan',
            visibility: ArchiveVisibility::Private,
            category: $category,
            subject: $subject,
            semester: $semester,
        );
        $archive->delete();

        $this->actingAs($admin)
            ->delete(route('admin.master-data.categories.destroy', $category))
            ->assertRedirect(route('admin.master-data.index', ['tab' => 'categories']))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);

        $this->actingAs($admin)
            ->delete(route('admin.master-data.subjects.destroy', $subject))
            ->assertRedirect(route('admin.master-data.index', ['tab' => 'subjects']))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('subjects', ['id' => $subject->id]);

        $this->actingAs($admin)
            ->delete(route('admin.master-data.semesters.destroy', $semester))
            ->assertRedirect(route('admin.master-data.index', ['tab' => 'semesters']))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('semesters', ['id' => $semester->id]);

        // 2. Unused Subject & Semester & Category can be created, updated, toggled, and deleted
        $this->actingAs($admin)
            ->post(route('admin.master-data.subjects.store'), [
                'code' => 'SI-777',
                'name' => 'Audit Sistem Informasi',
                'study_program' => 'Sistem Informasi',
            ])
            ->assertRedirect(route('admin.master-data.index', ['tab' => 'subjects']));

        $unusedSubject = Subject::where('code', 'SI-777')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.master-data.subjects.update', $unusedSubject), [
                'code' => 'SI-778',
                'name' => 'Audit SI Lanjut',
                'study_program' => 'Sistem Informasi',
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.master-data.index', ['tab' => 'subjects']));

        $this->actingAs($admin)
            ->patch(route('admin.master-data.subjects.toggle', $unusedSubject))
            ->assertRedirect(route('admin.master-data.index', ['tab' => 'subjects']));

        $this->assertFalse($unusedSubject->fresh()->is_active);

        $this->actingAs($admin)
            ->delete(route('admin.master-data.subjects.destroy', $unusedSubject))
            ->assertRedirect(route('admin.master-data.index', ['tab' => 'subjects']))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('subjects', ['id' => $unusedSubject->id]);

        $this->actingAs($admin)
            ->post(route('admin.master-data.semesters.store'), [
                'name' => 'Semester Khusus',
                'order_number' => 50,
            ])
            ->assertRedirect(route('admin.master-data.index', ['tab' => 'semesters']));

        $unusedSemester = Semester::where('name', 'Semester Khusus')->firstOrFail();

        $this->actingAs($admin)
            ->delete(route('admin.master-data.semesters.destroy', $unusedSemester))
            ->assertRedirect(route('admin.master-data.index', ['tab' => 'semesters']))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('semesters', ['id' => $unusedSemester->id]);

        $unusedCategory = Category::create([
            'name' => 'Kategori Sementara',
            'slug' => 'kategori-sementara',
            'icon' => 'folder',
            'sort_order' => 99,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.master-data.categories.destroy', $unusedCategory))
            ->assertRedirect(route('admin.master-data.index', ['tab' => 'categories']))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('categories', ['id' => $unusedCategory->id]);
    }

    public function test_admin_can_browse_public_archives_while_private_trashed_unpublished_and_inactive_stay_hidden(): void
    {
        $this->seed();
        Storage::fake('local');

        $admin = User::where('email', 'admin@arsipkuliah.test')->firstOrFail();
        $activeStudent = $this->createActiveStudent('2406401', 'Nadia Publik');
        $inactiveStudent = $this->createActiveStudent('2406402', 'Budi Nonaktif');

        $publicArchive = $this->uploadArchive($activeStudent, 'Panduan Algoritma Publik', ArchiveVisibility::Public);
        $privateArchive = $this->uploadArchive($activeStudent, 'Catatan Pribadi Rahasia', ArchiveVisibility::Private);
        $trashedPublic = $this->uploadArchive($activeStudent, 'Draft Publik Dihapus', ArchiveVisibility::Public);
        $trashedPublic->delete();

        $unpublishedPublic = $this->uploadArchive($activeStudent, 'Konten Diturunkan Admin', ArchiveVisibility::Public);
        $unpublishedPublic->update(['moderation_status' => ModerationStatus::Unpublished]);

        $inactiveOwnerPublic = $this->uploadArchive($inactiveStudent, 'Arsip Mahasiswa Nonaktif', ArchiveVisibility::Public);
        $inactiveStudent->update(['status' => UserStatus::Inactive]);

        // Students are forbidden from /admin/public-archives
        $this->actingAs($activeStudent)
            ->get(route('admin.public-archives.index'))
            ->assertForbidden();

        // Admin sees ONLY active student's visible public archive
        $this->actingAs($admin)
            ->get(route('admin.public-archives.index'))
            ->assertOk()
            ->assertSee('Panduan Algoritma Publik')
            ->assertSee('Nadia Publik')
            ->assertDontSee('Catatan Pribadi Rahasia')
            ->assertDontSee('Draft Publik Dihapus')
            ->assertDontSee('Konten Diturunkan Admin')
            ->assertDontSee('Arsip Mahasiswa Nonaktif');

        // Prefix search by NIM finds the student's public archive
        $this->actingAs($admin)
            ->get(route('admin.public-archives.index', ['q' => '2406401']))
            ->assertOk()
            ->assertSee('Panduan Algoritma Publik');

        // Detail JSON endpoint for Admin hides student-only favorite action
        $this->actingAs($admin)
            ->getJson(route('student.archives.show', $publicArchive))
            ->assertOk()
            ->assertJson([
                'title' => 'Panduan Algoritma Publik',
                'can_favorite' => false,
                'can_report' => false,
            ]);
    }

    public function test_admin_can_reset_student_password_and_student_logs_in_with_temporary_password(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@arsipkuliah.test')->firstOrFail();
        $student = $this->createActiveStudent('2406501', 'Rina Lupa Sandi');

        // Student cannot call admin password reset route (403)
        $this->actingAs($student)
            ->post(route('admin.students.reset-password', $student))
            ->assertForbidden();

        // Admin cannot reset another admin account through student management (404)
        $this->actingAs($admin)
            ->post(route('admin.students.reset-password', $admin))
            ->assertNotFound();

        // Admin resets temporary password for student
        $response = $this->actingAs($admin)
            ->post(route('admin.students.reset-password', $student));

        $response
            ->assertRedirect(route('admin.students.show', $student))
            ->assertSessionHas('temporary_password')
            ->assertSessionHas('success');

        $temporaryPassword = (string) session('temporary_password');
        $this->assertGreaterThanOrEqual(8, strlen($temporaryPassword));

        // Detail page displays temporary password once on redirected visit
        $this->actingAs($admin)
            ->withSession(['temporary_password' => $temporaryPassword])
            ->get(route('admin.students.show', $student))
            ->assertOk()
            ->assertSee($temporaryPassword);

        // Audit log records password reset without exposing plaintext password
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'user.password_reset',
            'subject_type' => 'User',
            'subject_id' => $student->id,
        ]);
        $this->assertDatabaseMissing('activity_logs', [
            'description' => $temporaryPassword,
        ]);

        // Old password stops working, new temporary password logs student in
        $this->post('/logout');

        $this->post(route('login.store'), [
            'identifier' => $student->email,
            'password' => 'password123',
        ])->assertSessionHasErrors('identifier');

        $this->post(route('login.store'), [
            'identifier' => $student->email,
            'password' => $temporaryPassword,
        ])->assertRedirect(route('student.dashboard'));

        $this->assertAuthenticatedAs($student->fresh());
    }

    public function test_admin_public_archives_supports_study_program_filter_and_most_downloaded_sort(): void
    {
        $this->seed();
        Storage::fake('local');

        $admin = User::where('email', 'admin@arsipkuliah.test')->firstOrFail();

        $tiStudent = $this->createActiveStudent('2406601', 'Mahasiswa TI');
        $siStudent = $this->createActiveStudent('2406602', 'Mahasiswa SI');
        $siStudent->studentProfile()->update(['study_program' => 'Teknik Informatika']);
        $tiStudent->studentProfile()->update(['study_program' => 'Sistem Informasi']);

        $popularSi = $this->uploadArchive($tiStudent, 'Modul Populer SI', ArchiveVisibility::Public);
        $popularSi->update(['download_count' => 15]);

        $rareTi = $this->uploadArchive($siStudent, 'Modul Jarang TI', ArchiveVisibility::Public);
        $rareTi->update(['download_count' => 2]);

        $this->actingAs($admin)
            ->get(route('admin.public-archives.index', ['study_program' => 'Sistem Informasi']))
            ->assertOk()
            ->assertSee('Modul Populer SI')
            ->assertDontSee('Modul Jarang TI');

        $this->actingAs($admin)
            ->get(route('admin.public-archives.index', ['sort' => 'most_downloaded']))
            ->assertOk()
            ->assertSeeInOrder(['Modul Populer SI', 'Modul Jarang TI']);
    }
}
