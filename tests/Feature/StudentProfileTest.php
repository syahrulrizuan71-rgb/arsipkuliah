<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\StorageQuota;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_student_can_update_name_and_avatar_without_modifying_nim_or_status(): void
    {
        Storage::fake('local');

        $student = User::factory()->active()->create([
            'name' => 'Rizky Lama',
            'email' => 'rizky@stmik.ac.id',
        ]);

        $profile = StudentProfile::create([
            'user_id' => $student->id,
            'nim' => '2401077',
            'study_program' => 'Teknik Informatika',
            'cohort_year' => 2024,
            'ktm_path' => "ktm/{$student->id}/ktm.jpg",
        ]);

        StorageQuota::create(['user_id' => $student->id]);

        $response = $this->actingAs($student)
            ->put(route('student.settings.profile'), [
                'name' => 'Rizky Baru',
                'nim' => '9999999',
                'email' => 'hacked@stmik.ac.id',
                'role' => 'admin',
                'status' => 'inactive',
                'avatar' => UploadedFile::fake()->image('avatar.png', 300, 300),
            ]);

        $response->assertRedirect(route('student.settings', ['tab' => 'profile']));

        $student->refresh();
        $profile->refresh();

        $this->assertSame('Rizky Baru', $student->name);
        $this->assertSame('rizky@stmik.ac.id', $student->email);
        $this->assertSame(UserRole::Student, $student->role);
        $this->assertSame(UserStatus::Active, $student->status);
        $this->assertSame('2401077', $profile->nim);

        $this->assertNotNull($student->avatar_path);
        $this->assertStringStartsWith("avatars/{$student->id}/", $student->avatar_path);
        $this->storageDisk('local')->assertExists($student->avatar_path);

        // Stream avatar securely via authenticated route
        $this->actingAs($student)
            ->get(route('student.profile.avatar'))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Activity log visible on settings activity tab
        $this->actingAs($student)
            ->get(route('student.settings', ['tab' => 'activity']))
            ->assertOk()
            ->assertSee('Memperbarui data profil akun.');
    }

    public function test_active_student_can_update_password_only_with_valid_current_password(): void
    {
        $student = User::factory()->active()->create([
            'password' => 'old-password',
        ]);

        StorageQuota::create(['user_id' => $student->id]);

        // Wrong current password fails
        $this->actingAs($student)
            ->put(route('student.settings.password'), [
                'current_password' => 'wrong-password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertSessionHasErrors('current_password');

        // Valid current password succeeds
        $this->actingAs($student)
            ->put(route('student.settings.password'), [
                'current_password' => 'old-password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertRedirect(route('student.settings', ['tab' => 'profile']));

        $student->refresh();
        $this->assertTrue(Hash::check('new-password-123', $student->password));
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $student->id,
            'action' => 'profile.password_updated',
        ]);
    }

    public function test_student_gender_updates_and_switches_banner_3d_illustration(): void
    {
        $student = User::factory()->active()->create(['name' => 'Rina Putri']);

        StudentProfile::create([
            'user_id' => $student->id,
            'nim' => '2408888',
            'gender' => 'female',
            'study_program' => 'Teknik Informatika',
            'cohort_year' => 2024,
            'ktm_path' => "ktm/{$student->id}/ktm.jpg",
        ]);

        StorageQuota::create(['user_id' => $student->id]);

        // Female profile renders female 3D banner illustration
        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('images/student-welcome-female.png');

        // Updating gender to male switches banner illustration immediately
        $this->actingAs($student)
            ->put(route('student.settings.profile'), [
                'name' => 'Rino Putra',
                'gender' => 'male',
            ])
            ->assertRedirect(route('student.settings', ['tab' => 'profile']));

        $this->assertSame('male', $student->fresh()->studentProfile->gender);

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('images/student-welcome-male.png');
    }
}
