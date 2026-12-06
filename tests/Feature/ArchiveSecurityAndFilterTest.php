<?php

namespace Tests\Feature;

use App\Enums\ArchiveVisibility;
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

class ArchiveSecurityAndFilterTest extends TestCase
{
    use RefreshDatabase;

    private function createActiveStudent(string $nim): User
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
            'quota_bytes' => 524288000,
            'used_bytes' => 0,
        ]);

        return $student;
    }

    public function test_owner_can_download_safely_and_other_student_is_blocked_from_private_archive(): void
    {
        $this->seed();
        Storage::fake('local');

        $owner = $this->createActiveStudent('2402001');
        $intruder = $this->createActiveStudent('2402002');
        $category = Category::firstOrFail();
        $subject = Subject::firstOrFail();
        $semester = Semester::firstOrFail();

        $archive = $this->app->make(ArchiveService::class)->create(
            $owner,
            [
                'title' => 'Skripsi Rahasia',
                'category_id' => $category->id,
                'subject_id' => $subject->id,
                'semester_id' => $semester->id,
                'academic_year' => '2026/2027',
                'visibility' => ArchiveVisibility::Private->value,
            ],
            UploadedFile::fake()->createWithContent('skripsi-final.pdf', '%PDF-1.4 rahasia'),
        );

        // Guest redirected to login
        $this->get(route('student.archives.show', $archive))->assertRedirect(route('login'));
        $this->get(route('student.archives.download', $archive))->assertRedirect(route('login'));

        // Owner downloads safely with nosniff header and download_count incremented
        $this->actingAs($owner)
            ->get(route('student.archives.download', $archive))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertDownload('skripsi-final.pdf');

        $this->assertSame(1, $archive->refresh()->download_count);

        // Owner JSON slide-over payload works
        $this->actingAs($owner)
            ->getJson(route('student.archives.show', $archive))
            ->assertOk()
            ->assertJsonPath('uuid', $archive->uuid)
            ->assertJsonPath('title', 'Skripsi Rahasia');

        // Intruder blocked from viewing, JSON, downloading, editing, updating, replacing, and deleting (Anti-IDOR)
        $this->actingAs($intruder)->get(route('student.archives.show', $archive))->assertNotFound();
        $this->actingAs($intruder)->getJson(route('student.archives.show', $archive))->assertNotFound();
        $this->actingAs($intruder)->get(route('student.archives.download', $archive))->assertNotFound();
        $this->actingAs($intruder)->get(route('student.archives.edit', $archive))->assertForbidden();
        $this->actingAs($intruder)->put(route('student.archives.update', $archive), [
            'title' => 'Diambil Alih',
            'category_id' => $category->id,
            'subject_id' => $subject->id,
            'semester_id' => $semester->id,
            'academic_year' => '2026/2027',
            'visibility' => 'public',
        ])->assertForbidden();
        $this->actingAs($intruder)->put(route('student.archives.replace-file', $archive), [
            'file' => UploadedFile::fake()->createWithContent('evil.pdf', '%PDF-1.4 evil'),
        ])->assertForbidden();
        $this->actingAs($intruder)->delete(route('student.archives.destroy', $archive))->assertForbidden();
    }

    public function test_public_archive_respects_allow_download_flag_for_other_students(): void
    {
        $this->seed();
        Storage::fake('local');

        $owner = $this->createActiveStudent('2402010');
        $viewer = $this->createActiveStudent('2402011');
        $category = Category::firstOrFail();
        $subject = Subject::firstOrFail();
        $semester = Semester::firstOrFail();

        $archive = $this->app->make(ArchiveService::class)->create(
            $owner,
            [
                'title' => 'Materi Jaringan Publik',
                'category_id' => $category->id,
                'subject_id' => $subject->id,
                'semester_id' => $semester->id,
                'academic_year' => '2026/2027',
                'visibility' => ArchiveVisibility::Public->value,
                'allow_download' => false,
            ],
            UploadedFile::fake()->createWithContent('materi.pdf', '%PDF-1.4 materi'),
        );

        // Other active student can view metadata, but cannot download when allow_download = false
        $this->actingAs($viewer)
            ->get(route('student.archives.show', $archive))
            ->assertOk()
            ->assertSee('Materi Jaringan Publik');

        $this->actingAs($viewer)
            ->get(route('student.archives.download', $archive))
            ->assertForbidden();

        // When owner enables allow_download, viewer can download
        $archive->update(['allow_download' => true]);

        $this->actingAs($viewer)
            ->get(route('student.archives.download', $archive))
            ->assertOk()
            ->assertDownload('materi.pdf');
    }

    public function test_search_filter_and_sorting_work_accurately_on_my_archives_and_dashboard(): void
    {
        $this->seed();
        Storage::fake('local');

        $student = $this->createActiveStudent('2402020');
        $catTugas = Category::where('slug', 'tugas-kuliah')->firstOrFail();
        $catProject = Category::where('slug', 'project-source-code')->firstOrFail();
        $subjWeb = Subject::where('code', 'IF301')->firstOrFail();
        $subjDb = Subject::where('code', 'IF201')->firstOrFail();
        $sem3 = Semester::where('name', 'Semester 3')->firstOrFail();
        $sem5 = Semester::where('name', 'Semester 5')->firstOrFail();

        $service = $this->app->make(ArchiveService::class);

        $a1 = $service->create($student, [
            'title' => 'Alpha Tugas Basis Data',
            'category_id' => $catTugas->id,
            'subject_id' => $subjDb->id,
            'semester_id' => $sem3->id,
            'academic_year' => '2025/2026',
            'visibility' => 'private',
        ], UploadedFile::fake()->createWithContent('alpha.pdf', '%PDF-1.4 '.str_repeat('A', 500)));

        $a2 = $service->create($student, [
            'title' => 'Zeta Project Laravel',
            'category_id' => $catProject->id,
            'subject_id' => $subjWeb->id,
            'semester_id' => $sem5->id,
            'academic_year' => '2026/2027',
            'visibility' => 'public',
        ], UploadedFile::fake()->createWithContent('zeta.zip', str_repeat('Z', 5000)));

        // Prefix search by title / subject
        $this->actingAs($student)
            ->get(route('student.archives.index', ['q' => 'Zeta']))
            ->assertOk()
            ->assertSee('Zeta Project Laravel')
            ->assertDontSee('Alpha Tugas Basis Data');

        // Mid-string word must NOT match under prefix search
        $this->actingAs($student)
            ->get(route('student.archives.index', ['q' => 'Laravel']))
            ->assertOk()
            ->assertDontSee('Zeta Project Laravel');

        // Filter by category
        $this->actingAs($student)
            ->get(route('student.archives.index', ['category_id' => $catTugas->id]))
            ->assertOk()
            ->assertSee('Alpha Tugas Basis Data')
            ->assertDontSee('Zeta Project Laravel');

        // Filter by subject & semester
        $this->actingAs($student)
            ->get(route('student.archives.index', ['subject_id' => $subjWeb->id, 'semester_id' => $sem5->id]))
            ->assertOk()
            ->assertSee('Zeta Project Laravel')
            ->assertDontSee('Alpha Tugas Basis Data');

        // Sorting: title_asc vs size_desc
        $this->actingAs($student)
            ->get(route('student.archives.index', ['sort' => 'title_asc']))
            ->assertOk()
            ->assertSeeInOrder(['Alpha Tugas Basis Data', 'Zeta Project Laravel']);

        $this->actingAs($student)
            ->get(route('student.archives.index', ['sort' => 'size_desc']))
            ->assertOk()
            ->assertSeeInOrder(['Zeta Project Laravel', 'Alpha Tugas Basis Data']);

        // Dashboard renders real categories, recent files, and quota
        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Alpha Tugas Basis Data')
            ->assertSee('Zeta Project Laravel');

        $this->assertNotNull($a1->uuid);
        $this->assertNotNull($a2->uuid);
    }
}
