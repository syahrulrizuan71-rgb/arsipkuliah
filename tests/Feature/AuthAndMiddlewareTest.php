<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\StorageQuota;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_student_can_login_with_email_and_nim_and_logout(): void
    {
        $student = User::factory()->active()->create([
            'email' => 'andi@stmik.ac.id',
            'password' => 'secret123',
        ]);

        StudentProfile::create([
            'user_id' => $student->id,
            'nim' => '2401010',
            'study_program' => 'Teknik Informatika',
            'cohort_year' => 2024,
            'ktm_path' => "ktm/{$student->id}/ktm.jpg",
        ]);

        StorageQuota::create(['user_id' => $student->id]);

        // Login with email
        $this->followingRedirects()->post(route('login.store'), [
            'identifier' => 'andi@stmik.ac.id',
            'password' => 'secret123',
        ])
            ->assertOk()
            ->assertSee("Selamat datang, {$student->name}!", false)
            ->assertSee('fixed top-4 right-4 left-4', false);

        $this->assertAuthenticatedAs($student);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $student->id,
            'action' => 'user.logged_in',
        ]);

        // Logout
        $this->followingRedirects()->post(route('logout'))
            ->assertOk()
            ->assertSee('Anda telah berhasil keluar.', false)
            ->assertSee('fixed top-4 right-4 left-4', false);
        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $student->id,
            'action' => 'user.logged_out',
        ]);

        // Login with NIM
        $this->post(route('login.store'), [
            'identifier' => '2401010',
            'password' => 'secret123',
        ])->assertRedirect(route('student.dashboard'));

        $this->assertAuthenticatedAs($student);
    }

    public function test_admin_login_redirects_to_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@arsipkuliah.test',
            'password' => 'password',
        ]);

        $this->post(route('login.store'), [
            'identifier' => 'admin@arsipkuliah.test',
            'password' => 'password',
        ])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('success', "Selamat datang, {$admin->name}!");

        $this->assertAuthenticatedAs($admin);
    }

    public function test_login_rate_limiting_blocks_after_five_failed_attempts(): void
    {
        User::factory()->active()->create([
            'email' => 'ratelimit@stmik.ac.id',
            'password' => 'correct-password',
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), [
                'identifier' => 'ratelimit@stmik.ac.id',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('identifier');
        }

        $response = $this->post(route('login.store'), [
            'identifier' => 'ratelimit@stmik.ac.id',
            'password' => 'correct-password',
        ]);

        $response->assertSessionHasErrors('identifier');
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login_and_active_middleware_logs_them_out(): void
    {
        $inactive = User::factory()->create([
            'email' => 'nonaktif@stmik.ac.id',
            'password' => 'password123',
            'role' => UserRole::Student,
            'status' => UserStatus::Inactive,
        ]);

        $this->post(route('login.store'), [
            'identifier' => 'nonaktif@stmik.ac.id',
            'password' => 'password123',
        ])->assertSessionHasErrors('identifier');

        $this->assertGuest();

        // Simulate an already authenticated user whose account gets deactivated
        $this->actingAs($inactive)
            ->get(route('student.dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_pending_and_rejected_students_are_redirected_to_verification_notice(): void
    {
        $pending = User::factory()->create(['status' => UserStatus::Pending]);
        $rejected = User::factory()->create(['status' => UserStatus::Rejected]);

        $this->actingAs($pending)
            ->get(route('student.dashboard'))
            ->assertRedirect(route('verification.notice'));

        $this->actingAs($rejected)
            ->get(route('student.settings'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_student_is_forbidden_from_admin_routes_and_ktm_stream(): void
    {
        $student = User::factory()->active()->create();
        $otherStudent = User::factory()->create(['status' => UserStatus::Pending]);
        $otherProfile = StudentProfile::create([
            'user_id' => $otherStudent->id,
            'nim' => '2401055',
            'study_program' => 'Sistem Informasi',
            'cohort_year' => 2024,
            'ktm_path' => "ktm/{$otherStudent->id}/ktm.jpg",
        ]);

        $this->actingAs($student)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->actingAs($student)
            ->get(route('admin.verifications.index'))
            ->assertForbidden();

        $this->actingAs($student)
            ->get(route('admin.students.ktm', $otherProfile))
            ->assertForbidden();
    }
}
