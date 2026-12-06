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
use App\Services\FavoriteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicCatalogAndShareLinkTest extends TestCase
{
    use RefreshDatabase;

    private function createStudent(string $nim, UserStatus $status = UserStatus::Active, ?string $name = null): User
    {
        $student = User::factory()->create([
            'name' => $name ?? 'Mahasiswa '.$nim,
            'password' => 'password123',
            'status' => $status,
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
        bool $allowDownload = true,
        ?Category $category = null,
        ?Subject $subject = null,
        ?Semester $semester = null,
        int $size = 2000,
    ): Archive {
        $category ??= Category::firstOrFail();
        $subject ??= Subject::firstOrFail();
        $semester ??= Semester::firstOrFail();

        $file = UploadedFile::fake()->createWithContent(
            strtolower(str_replace(' ', '-', $title)).'.pdf',
            '%PDF-1.4 '.str_repeat('A', max(1, $size - 9)),
        );

        return $this->app->make(ArchiveService::class)->create($owner, [
            'title' => $title,
            'category_id' => $category->id,
            'subject_id' => $subject->id,
            'semester_id' => $semester->id,
            'academic_year' => '2026/2027',
            'visibility' => $visibility->value,
            'allow_download' => $allowDownload,
        ], $file);
    }

    public function test_guest_opening_share_link_or_public_catalog_redirects_to_login_and_intended_archive(): void
    {
        $this->seed();
        Storage::fake('local');

        $owner = $this->createStudent('2405001');
        $viewer = $this->createStudent('2405002');
        $archive = $this->uploadArchive($owner, 'Modul Algoritma Publik');

        // Guest blocked from /public-archives
        $this->get(route('student.public-archives.index'))->assertRedirect(route('login'));

        // Guest opens Share Link -> redirected to login with url.intended stored
        $shareUrl = route('student.archives.show', $archive);
        $this->get($shareUrl)->assertRedirect(route('login'));

        // After active student logs in, redirected straight back to the Share Link
        $this->post(route('login.store'), [
            'identifier' => $viewer->email,
            'password' => 'password123',
        ])->assertRedirect($shareUrl);

        $this->get($shareUrl)
            ->assertOk()
            ->assertSee('Modul Algoritma Publik');
    }

    public function test_non_active_accounts_are_blocked_from_public_catalog_and_favorites(): void
    {
        $this->seed();

        $pending = $this->createStudent('2405010', UserStatus::Pending);
        $rejected = $this->createStudent('2405011', UserStatus::Rejected);
        $inactive = $this->createStudent('2405012', UserStatus::Inactive);

        $this->actingAs($pending)->get(route('student.public-archives.index'))->assertRedirect(route('verification.notice'));
        $this->actingAs($pending)->get(route('student.favorites.index'))->assertRedirect(route('verification.notice'));

        $this->actingAs($rejected)->get(route('student.public-archives.index'))->assertRedirect(route('verification.notice'));
        $this->actingAs($rejected)->get(route('student.favorites.index'))->assertRedirect(route('verification.notice'));

        $this->actingAs($inactive)->get(route('student.public-archives.index'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_public_catalog_filters_strictly_and_supports_search_filter_and_sort(): void
    {
        $this->seed();
        Storage::fake('local');

        $activeOwner = $this->createStudent('2405020', UserStatus::Active, 'Siti Rahmawati');
        $inactiveOwner = $this->createStudent('2405021', UserStatus::Inactive, 'Akun Nonaktif');
        $viewer = $this->createStudent('2405022');

        $catTugas = Category::where('slug', 'tugas-kuliah')->firstOrFail();
        $catProject = Category::where('slug', 'project-source-code')->firstOrFail();
        $subjWeb = Subject::where('code', 'IF301')->firstOrFail();
        $subjDb = Subject::where('code', 'IF201')->firstOrFail();
        $sem3 = Semester::where('name', 'Semester 3')->firstOrFail();
        $sem5 = Semester::where('name', 'Semester 5')->firstOrFail();

        $pub1 = $this->uploadArchive($activeOwner, 'Alpha Basis Data', ArchiveVisibility::Public, true, $catTugas, $subjDb, $sem3, 1500);
        $pub2 = $this->uploadArchive($activeOwner, 'Zeta Web Laravel', ArchiveVisibility::Public, false, $catProject, $subjWeb, $sem5, 6000);
        $privateArchive = $this->uploadArchive($activeOwner, 'Arsip Privat Tersembunyi', ArchiveVisibility::Private);
        $trashedPublic = $this->uploadArchive($activeOwner, 'Arsip Publik Di Sampah', ArchiveVisibility::Public);
        $trashedPublic->delete();

        $unpublishedPublic = $this->uploadArchive($activeOwner, 'Arsip Publik Unpublished', ArchiveVisibility::Public);
        $unpublishedPublic->update(['moderation_status' => ModerationStatus::Unpublished]);

        $inactiveOwnerPublic = $this->uploadArchive($inactiveOwner, 'Arsip Milik Akun Nonaktif', ArchiveVisibility::Public);

        // Catalog shows ONLY valid public archives
        $this->actingAs($viewer)
            ->get(route('student.public-archives.index'))
            ->assertOk()
            ->assertSee('Alpha Basis Data')
            ->assertSee('Zeta Web Laravel')
            ->assertDontSee('Arsip Privat Tersembunyi')
            ->assertDontSee('Arsip Publik Di Sampah')
            ->assertDontSee('Arsip Publik Unpublished')
            ->assertDontSee('Arsip Milik Akun Nonaktif');

        // Prefix search by title / subject / owner name
        $this->actingAs($viewer)
            ->get(route('student.public-archives.index', ['q' => 'Zeta']))
            ->assertOk()
            ->assertSee('Zeta Web Laravel')
            ->assertDontSee('Alpha Basis Data');

        // Mid-string word must NOT match under prefix search
        $this->actingAs($viewer)
            ->get(route('student.public-archives.index', ['q' => 'Laravel']))
            ->assertOk()
            ->assertDontSee('Zeta Web Laravel');

        // Filter by category, subject, semester
        $this->actingAs($viewer)
            ->get(route('student.public-archives.index', [
                'category_id' => $catTugas->id,
                'subject_id' => $subjDb->id,
                'semester_id' => $sem3->id,
            ]))
            ->assertOk()
            ->assertSee('Alpha Basis Data')
            ->assertDontSee('Zeta Web Laravel');

        // Sorting: size_desc & title_asc
        $this->actingAs($viewer)
            ->get(route('student.public-archives.index', ['sort' => 'size_desc']))
            ->assertOk()
            ->assertSeeInOrder(['Zeta Web Laravel', 'Alpha Basis Data']);

        $this->actingAs($viewer)
            ->get(route('student.public-archives.index', ['sort' => 'title_asc']))
            ->assertOk()
            ->assertSeeInOrder(['Alpha Basis Data', 'Zeta Web Laravel']);

        // Public allow_download = false blocks download (403) while allowing detail view
        $this->actingAs($viewer)->get(route('student.archives.show', $pub2))->assertOk();
        $this->actingAs($viewer)->get(route('student.archives.download', $pub2))->assertForbidden();

        // Public allow_download = true allows download
        $this->actingAs($viewer)->get(route('student.archives.download', $pub1))->assertOk();

        $this->assertNotNull($privateArchive->uuid);
        $this->assertNotNull($inactiveOwnerPublic->uuid);
    }

    public function test_switching_public_to_private_instantly_revokes_catalog_share_link_and_favorites_and_restores_same_uuid(): void
    {
        $this->seed();
        Storage::fake('local');

        $owner = $this->createStudent('2405030');
        $viewer = $this->createStudent('2405031');
        $archive = $this->uploadArchive($owner, 'Modul Jaringan Publik', ArchiveVisibility::Public);
        $shareUrl = route('student.archives.show', $archive);

        // Viewer favorites the public archive
        $this->app->make(FavoriteService::class)->toggle($viewer, $archive);

        $this->actingAs($viewer)->get(route('student.public-archives.index'))->assertSee('Modul Jaringan Publik');
        $this->actingAs($viewer)->get(route('student.favorites.index'))->assertSee('Modul Jaringan Publik');
        $this->actingAs($viewer)->get($shareUrl)->assertOk();

        // Owner changes visibility from Public -> Private
        $this->app->make(ArchiveService::class)->updateMetadata($archive, [
            'title' => $archive->title,
            'category_id' => $archive->category_id,
            'subject_id' => $archive->subject_id,
            'semester_id' => $archive->semester_id,
            'academic_year' => $archive->academic_year,
            'visibility' => ArchiveVisibility::Private->value,
            'allow_download' => true,
        ], $owner);

        // Instantly hidden from catalog, hidden from viewer's favorites, and Share Link denied (404)
        $this->actingAs($viewer)->get(route('student.public-archives.index'))->assertDontSee('Modul Jaringan Publik');
        $this->actingAs($viewer)->get(route('student.favorites.index'))->assertDontSee('Modul Jaringan Publik');
        $this->actingAs($viewer)->get($shareUrl)->assertNotFound();

        // When owner switches back to Public, the exact same UUID Share Link & Favorite work again
        $this->app->make(ArchiveService::class)->updateMetadata($archive->fresh(), [
            'title' => $archive->title,
            'category_id' => $archive->category_id,
            'subject_id' => $archive->subject_id,
            'semester_id' => $archive->semester_id,
            'academic_year' => $archive->academic_year,
            'visibility' => ArchiveVisibility::Public->value,
            'allow_download' => true,
        ], $owner);

        $this->actingAs($viewer)->get($shareUrl)->assertOk()->assertSee('Modul Jaringan Publik');
        $this->actingAs($viewer)->get(route('student.favorites.index'))->assertSee('Modul Jaringan Publik');
    }

    public function test_public_catalog_supports_study_program_filter_and_most_downloaded_sort(): void
    {
        $this->seed();
        Storage::fake('local');

        $tiOwner = $this->createStudent('2405040', UserStatus::Active, 'Owner TI');
        $siOwner = $this->createStudent('2405041', UserStatus::Active, 'Owner SI');
        $siOwner->studentProfile()->update(['study_program' => 'Sistem Informasi']);

        $viewer = $this->createStudent('2405042', UserStatus::Active, 'Viewer Mahasiswa');

        $tiLow = $this->uploadArchive($tiOwner, 'Catatan Algoritma TI', ArchiveVisibility::Public);
        $tiLow->update(['download_count' => 3]);

        $siPopular = $this->uploadArchive($siOwner, 'Basis Data Populer SI', ArchiveVisibility::Public);
        $siPopular->update(['download_count' => 25]);

        // Filter by study_program isolates matching students and keeps parameter in category tab URLs
        $response = $this->actingAs($viewer)
            ->get(route('student.public-archives.index', ['study_program' => 'Sistem Informasi']));

        $response
            ->assertOk()
            ->assertSee('Basis Data Populer SI')
            ->assertDontSee('Catatan Algoritma TI')
            ->assertSee('study_program=Sistem', false);

        // Sort by most_downloaded orders highest download_count first
        $this->actingAs($viewer)
            ->get(route('student.public-archives.index', ['sort' => 'most_downloaded']))
            ->assertOk()
            ->assertSeeInOrder(['Basis Data Populer SI', 'Catatan Algoritma TI']);
    }
}
