<?php

namespace Tests\Feature;

use App\Enums\UserStatus;
use App\Models\StorageQuota;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaFoundationTest extends TestCase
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

    public function test_pwa_manifest_and_icons_exist_and_have_valid_square_dimensions(): void
    {
        $manifestPath = public_path('manifest.json');
        $this->assertFileExists($manifestPath);

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $this->assertSame(JSON_ERROR_NONE, json_last_error());
        $this->assertIsArray($manifest);

        $this->assertSame('standalone', $manifest['display'] ?? null);
        $this->assertSame('/', $manifest['start_url'] ?? null);
        $this->assertSame('/', $manifest['scope'] ?? null);
        $this->assertSame('ARSIPKULIAH', $manifest['short_name'] ?? null);
        $this->assertSame('id', $manifest['lang'] ?? null);

        $icons = $manifest['icons'] ?? [];
        $this->assertCount(3, $icons);

        foreach ($icons as $icon) {
            $relativePath = ltrim((string) ($icon['src'] ?? ''), '/');
            $fullPath = public_path($relativePath);
            $this->assertFileExists($fullPath);

            [$width, $height] = getimagesize($fullPath);
            $this->assertSame($width, $height);
            $this->assertSame("{$width}x{$height}", $icon['sizes'] ?? null);
        }

        $appleTouchPath = public_path('images/pwa/apple-touch-icon.png');
        $this->assertFileExists($appleTouchPath);
        [$appleWidth, $appleHeight] = getimagesize($appleTouchPath);
        $this->assertSame(180, $appleWidth);
        $this->assertSame(180, $appleHeight);
    }

    public function test_service_worker_exists_and_enforces_privacy_first_network_only_boundaries(): void
    {
        $swPath = public_path('sw.js');
        $this->assertFileExists($swPath);

        $script = (string) file_get_contents($swPath);

        $this->assertStringContainsString("request.method !== 'GET'", $script);
        $this->assertStringContainsString('url.origin !== self.location.origin', $script);
        $this->assertStringContainsString('isCacheableStaticAsset', $script);
        $this->assertStringContainsString("'/build/'", $script);
        $this->assertStringContainsString("'/images/'", $script);
        $this->assertStringContainsString("const OFFLINE_URL = '/offline';", $script);

        // Private routes must stay network-only and never appear in the precache allowlist
        $this->assertStringNotContainsString('/dashboard', $script);
        $this->assertStringNotContainsString('/admin', $script);
        $this->assertStringNotContainsString('/archives', $script);
        $this->assertStringNotContainsString('/notifications', $script);
    }

    public function test_offline_fallback_route_renders_clean_guest_page_without_install_banner(): void
    {
        $response = $this->get(route('offline'));

        $response->assertOk();
        $response->assertSee('Tidak Ada Koneksi Internet');
        $response->assertSee('viewport-fit=cover', false);
        $response->assertSee('manifest.json', false);
        $response->assertSee('id="pwa-theme-color"', false);
        $response->assertDontSee('aria-label="Pasang aplikasi ARSIPKULIAH"', false);
    }

    public function test_guest_student_and_admin_layouts_include_pwa_head_safe_areas_and_install_banner(): void
    {
        $this->seed();

        $student = $this->createStudent('2601001');
        $admin = User::where('email', 'admin@arsipkuliah.test')->firstOrFail();

        $guestResponse = $this->get(route('home'));
        $guestResponse->assertOk();
        $guestResponse->assertSee('viewport-fit=cover', false);
        $guestResponse->assertSee('manifest.json', false);
        $guestResponse->assertSee('id="pwa-theme-color"', false);
        $guestResponse->assertSee('apple-touch-icon.png', false);
        $guestResponse->assertSee('pwa-safe-top', false);
        $guestResponse->assertSee('pwa-safe-bottom', false);
        $guestResponse->assertSee('arsipCreatePwaInstallBanner', false);
        $guestResponse->assertSee('aria-label="Pasang aplikasi ARSIPKULIAH"', false);

        $studentResponse = $this->actingAs($student)->get(route('student.dashboard'));
        $studentResponse->assertOk();
        $studentResponse->assertSee('viewport-fit=cover', false);
        $studentResponse->assertSee('manifest.json', false);
        $studentResponse->assertSee('id="pwa-theme-color"', false);
        $studentResponse->assertSee('pwa-header-safe', false);
        $studentResponse->assertSee('pwa-safe-y', false);
        $studentResponse->assertSee('pwa-safe-bottom', false);
        $studentResponse->assertSee('pwa-toast-safe', false);
        $studentResponse->assertSee('arsipCreatePwaInstallBanner', false);

        $adminResponse = $this->actingAs($admin)->get(route('admin.dashboard'));
        $adminResponse->assertOk();
        $adminResponse->assertSee('viewport-fit=cover', false);
        $adminResponse->assertSee('manifest.json', false);
        $adminResponse->assertSee('id="pwa-theme-color"', false);
        $adminResponse->assertSee('pwa-header-safe', false);
        $adminResponse->assertSee('pwa-safe-y', false);
        $adminResponse->assertSee('pwa-safe-bottom', false);
        $adminResponse->assertSee('pwa-toast-safe', false);
        $adminResponse->assertSee('arsipCreatePwaInstallBanner', false);
    }
}
