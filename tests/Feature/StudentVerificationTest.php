<?php

namespace Tests\Feature;

use App\Enums\UserStatus;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_ktm_from_private_storage_and_approve_student(): void
    {
        $this->seed();
        Storage::fake('local');

        $admin = User::where('email', 'admin@arsipkuliah.test')->firstOrFail();
        $student = User::factory()->create(['status' => UserStatus::Pending]);

        $ktmPath = UploadedFile::fake()->image('ktm.jpg')->store("ktm/{$student->id}", 'local');
        $profile = StudentProfile::create([
            'user_id' => $student->id,
            'nim' => '2401020',
            'study_program' => 'Teknik Informatika',
            'cohort_year' => 2024,
            'ktm_path' => $ktmPath,
        ]);

        // Admin streams KTM with nosniff header
        $this->actingAs($admin)
            ->get(route('admin.students.ktm', $profile))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Admin approves student
        $this->actingAs($admin)
            ->post(route('admin.verifications.approve', $profile))
            ->assertRedirect(route('admin.verifications.index', ['status' => 'pending']));

        $student->refresh();
        $profile->refresh();

        $this->assertSame(UserStatus::Active, $student->status);
        $this->assertSame($admin->id, $profile->verified_by);
        $this->assertNotNull($profile->verified_at);
        $this->assertNull($profile->verification_note);

        // Quota initialized to default 500 MB with 0 used bytes (KTM does not deduct quota)
        $this->assertDatabaseHas('storage_quotas', [
            'user_id' => $student->id,
            'quota_bytes' => 524288000,
            'used_bytes' => 0,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'user.verified',
            'subject_id' => $profile->id,
        ]);

        // Now student can access dashboard and /verification-notice redirects to dashboard
        $this->actingAs($student)
            ->get(route('verification.notice'))
            ->assertRedirect(route('student.dashboard'));

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk();
    }

    public function test_admin_can_reject_student_and_student_can_resubmit_verification(): void
    {
        $this->seed();
        Storage::fake('local');

        $admin = User::where('email', 'admin@arsipkuliah.test')->firstOrFail();
        $student = User::factory()->create([
            'name' => 'Dina Awal',
            'status' => UserStatus::Pending,
        ]);

        $oldKtmPath = UploadedFile::fake()->image('ktm-buram.jpg')->store("ktm/{$student->id}", 'local');
        $profile = StudentProfile::create([
            'user_id' => $student->id,
            'nim' => '2401030',
            'study_program' => 'Teknik Informatika',
            'cohort_year' => 2024,
            'ktm_path' => $oldKtmPath,
        ]);

        // Rejection without reason must fail validation
        $this->actingAs($admin)
            ->post(route('admin.verifications.reject', $profile), [
                'verification_note' => '',
            ])
            ->assertSessionHasErrors('verification_note');

        // Rejection with valid reason
        $this->actingAs($admin)
            ->post(route('admin.verifications.reject', $profile), [
                'verification_note' => 'Foto KTM terlalu buram, mohon unggah ulang yang jelas.',
            ])
            ->assertRedirect(route('admin.verifications.index', ['status' => 'pending']));

        $student->refresh();
        $profile->refresh();

        $this->assertSame(UserStatus::Rejected, $student->status);
        $this->assertSame('Foto KTM terlalu buram, mohon unggah ulang yang jelas.', $profile->verification_note);

        // Rejected student sees notice with rejection note
        $this->actingAs($student)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('Foto KTM terlalu buram, mohon unggah ulang yang jelas.');

        // Rejected student resubmits corrected data & clearer KTM photo
        $this->actingAs($student)
            ->post(route('verification.resubmit'), [
                'name' => 'Dina Perbaikan',
                'study_program' => 'Sistem Informasi',
                'cohort_year' => 2025,
                'ktm' => UploadedFile::fake()->image('ktm-jelas.png', 1000, 600),
            ])
            ->assertRedirect(route('verification.notice'));

        $student->refresh();
        $profile->refresh();

        $this->assertSame(UserStatus::Pending, $student->status);
        $this->assertSame('Dina Perbaikan', $student->name);
        $this->assertSame('Sistem Informasi', $profile->study_program);
        $this->assertSame(2025, $profile->cohort_year);
        $this->assertNull($profile->verification_note);
        $this->assertNotSame($oldKtmPath, $profile->ktm_path);

        // New KTM exists and old KTM was deleted after commit
        $this->storageDisk('local')->assertExists($profile->ktm_path);
        $this->storageDisk('local')->assertMissing($oldKtmPath);
    }
}
