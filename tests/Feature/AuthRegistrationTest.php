<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_register_with_unique_nim_and_ktm_photo(): void
    {
        Storage::fake('local');

        $response = $this->post(route('register.store'), [
            'name' => 'Budi Santoso',
            'email' => 'budi@stmik.ac.id',
            'nim' => '2401001',
            'study_program' => 'Teknik Informatika',
            'cohort_year' => 2024,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'ktm' => UploadedFile::fake()->image('ktm-budi.jpg', 800, 500)->size(500),
        ]);

        $response->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'budi@stmik.ac.id')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(UserRole::Student, $user->role);
        $this->assertSame(UserStatus::Pending, $user->status);

        $profile = $user->studentProfile;
        $this->assertNotNull($profile);
        $this->assertSame('2401001', $profile->nim);
        $this->assertStringStartsWith("ktm/{$user->id}/", $profile->ktm_path);
        $this->storageDisk('local')->assertExists($profile->ktm_path);

        // KTM photo must never consume archive storage quota (AC-06)
        $this->assertDatabaseMissing('storage_quotas', ['user_id' => $user->id]);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'user.registered',
        ]);
    }

    public function test_registration_rejects_duplicate_email_or_nim(): void
    {
        Storage::fake('local');

        $existing = User::factory()->create(['email' => 'existing@stmik.ac.id']);
        StudentProfile::create([
            'user_id' => $existing->id,
            'nim' => '2401099',
            'study_program' => 'Sistem Informasi',
            'cohort_year' => 2024,
            'ktm_path' => "ktm/{$existing->id}/old.jpg",
        ]);

        $response = $this->post(route('register.store'), [
            'name' => 'Duplikat User',
            'email' => 'existing@stmik.ac.id',
            'nim' => '2401099',
            'study_program' => 'Sistem Informasi',
            'cohort_year' => 2024,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'ktm' => UploadedFile::fake()->image('ktm.png'),
        ]);

        $response->assertSessionHasErrors(['email', 'nim']);
        $this->assertGuest();
    }

    public function test_registration_rejects_invalid_ktm_file_type_or_size_over_2mb(): void
    {
        Storage::fake('local');

        $invalidTypeResponse = $this->post(route('register.store'), [
            'name' => 'Rina Putri',
            'email' => 'rina@stmik.ac.id',
            'nim' => '2401002',
            'study_program' => 'Teknik Informatika',
            'cohort_year' => 2024,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'ktm' => UploadedFile::fake()->create('ktm.pdf', 100, 'application/pdf'),
        ]);

        $invalidTypeResponse->assertSessionHasErrors(['ktm']);
        $this->assertGuest();

        $oversizedResponse = $this->post(route('register.store'), [
            'name' => 'Rina Putri',
            'email' => 'rina@stmik.ac.id',
            'nim' => '2401002',
            'study_program' => 'Teknik Informatika',
            'cohort_year' => 2024,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'ktm' => UploadedFile::fake()->image('ktm-large.jpg')->size(2500),
        ]);

        $oversizedResponse->assertSessionHasErrors(['ktm']);
        $this->assertGuest();
    }
}
