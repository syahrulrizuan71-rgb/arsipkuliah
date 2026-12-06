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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LiveFilterMarkupTest extends TestCase
{
    use RefreshDatabase;

    private function createStudent(string $nim): User
    {
        $student = User::factory()->create([
            'status' => UserStatus::Active,
        ]);

        StudentProfile::create([
            'user_id' => $student->id,
            'nim' => $nim,
            'study_program' => 'Teknik Informatika',
            'cohort_year' => 2026,
            'ktm_path' => "ktm/{$student->id}/ktm.jpg",
        ]);

        StorageQuota::create([
            'user_id' => $student->id,
            'quota_bytes' => 524288000,
            'used_bytes' => 0,
        ]);

        return $student;
    }

    private function uploadArchive(User $owner, string $title, int $categoryId): Archive
    {
        $file = UploadedFile::fake()->createWithContent('dokumen.pdf', '%PDF-1.4 content');

        return $this->app->make(ArchiveService::class)->create($owner, [
            'title' => $title,
            'category_id' => $categoryId,
            'subject_id' => Subject::firstOrFail()->id,
            'semester_id' => Semester::firstOrFail()->id,
            'academic_year' => '2026/2027',
            'visibility' => ArchiveVisibility::Public->value,
            'allow_download' => true,
        ], $file);
    }

    public function test_dashboard_and_archive_listings_render_live_filter_hooks_for_seamless_tab_switching(): void
    {
        $this->seed();
        Storage::fake('local');

        $student = $this->createStudent('2602001');
        $admin = User::where('email', 'admin@arsipkuliah.test')->firstOrFail();

        $categories = Category::orderBy('sort_order')->take(2)->get();
        $firstCategory = $categories[0];
        $secondCategory = $categories[1];

        $this->uploadArchive($student, 'Modul Kategori Pertama', $firstCategory->id);

        // Filtered dashboard request targeting second empty category renders reset hook and updates active tab marker
        $filteredDashboard = $this->actingAs($student)->get(route('student.dashboard', [
            'category_id' => $secondCategory->id,
        ]));

        $filteredDashboard->assertOk();
        $filteredDashboard->assertSee('data-live-filter-tabs', false);
        $filteredDashboard->assertSee('data-live-filter-link', false);
        $filteredDashboard->assertSee('data-live-search-form', false);
        $filteredDashboard->assertSee('data-live-search-results', false);
        $filteredDashboard->assertSee('data-live-filter-reset', false);
        $filteredDashboard->assertSee('Tidak ada arsip yang cocok');

        foreach ([
            route('student.archives.index'),
            route('student.favorites.index'),
            route('student.public-archives.index'),
        ] as $url) {
            $page = $this->actingAs($student)->get($url);
            $page->assertOk();
            $page->assertSee('data-live-filter-tabs', false);
            $page->assertSee('data-live-filter-link', false);
            $page->assertSee('data-live-search-form', false);
            $page->assertSee('data-live-search-results', false);
        }

        $adminPage = $this->actingAs($admin)->get(route('admin.public-archives.index'));
        $adminPage->assertOk();
        $adminPage->assertSee('data-live-filter-tabs', false);
        $adminPage->assertSee('data-live-filter-link', false);
        $adminPage->assertSee('data-live-search-form', false);
        $adminPage->assertSee('data-live-search-results', false);
        $adminPage->assertSee('Salin Link');

        // Verify balanced mobile card actions across Dashboard, Favorit, Trash, and Master Data
        $studentDashboard = $this->actingAs($student)->get(route('student.dashboard'));
        $studentDashboard->assertOk();
        $studentDashboard->assertSee('aria-label="Menu aksi arsip"', false);
        $studentDashboard->assertSee('flex-col items-start gap-2.5 pr-28 sm:flex-row', false);
        $studentDashboard->assertSee('max-h-18 w-auto object-contain object-bottom sm:max-h-full', false);

        $student->favorites()->create(['archive_id' => $archiveId = Archive::firstOrFail()->id]);
        $favoritesPage = $this->actingAs($student)->get(route('student.favorites.index'));
        $favoritesPage->assertOk();
        $favoritesPage->assertSee('aria-label="Menu aksi arsip favorit"', false);
        $favoritesPage->assertSee('Milik Anda');
        $favoritesPage->assertSee('pr-28', false);
        $favoritesPage->assertSee('max-h-18 w-auto object-contain object-bottom sm:max-h-full', false);

        Archive::findOrFail($archiveId)->delete();
        $trashPage = $this->actingAs($student)->get(route('student.trash.index'));
        $trashPage->assertOk();
        $trashPage->assertSee('grid grid-cols-2 gap-2 border-t border-neutral-100 pt-2.5 text-xs', false);

        foreach (['categories', 'subjects', 'semesters'] as $tab) {
            $masterPage = $this->actingAs($admin)->get(route('admin.master-data.index', ['tab' => $tab]));
            $masterPage->assertOk();
            $masterPage->assertSee('flex flex-wrap items-center gap-2', false);
            $masterPage->assertSee('h-18 w-auto object-contain object-bottom sm:h-24 lg:h-26', false);
        }

        $adminDashboard = $this->actingAs($admin)->get(route('admin.dashboard'));
        $adminDashboard->assertOk();
        $adminDashboard->assertSee('Halo,', false);
        $adminDashboard->assertSee('Selamat datang,', false);
    }
}
