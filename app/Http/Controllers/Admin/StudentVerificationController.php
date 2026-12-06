<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VerifyStudentRequest;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\FileStorageService;
use App\Services\VerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentVerificationController extends Controller
{
    public function index(Request $request): View
    {
        $allowedStatuses = [
            UserStatus::Pending->value,
            UserStatus::Rejected->value,
            UserStatus::Active->value,
        ];

        $status = (string) $request->query('status', UserStatus::Pending->value);
        if (! in_array($status, $allowedStatuses, true)) {
            $status = UserStatus::Pending->value;
        }

        $search = trim((string) $request->query('search', ''));

        $profiles = StudentProfile::with(['user', 'verifier'])
            ->whereHas('user', function ($query) use ($status): void {
                $query->where('role', UserRole::Student)
                    ->where('status', $status);
            })
            ->when($search !== '', function ($query) use ($search): void {
                $prefix = "{$search}%";

                $query->where(function ($subQuery) use ($prefix): void {
                    $subQuery->where('nim', 'like', $prefix)
                        ->orWhere('study_program', 'like', $prefix)
                        ->orWhereHas('user', function ($userQuery) use ($prefix): void {
                            $userQuery->where('name', 'like', $prefix)
                                ->orWhere('email', 'like', $prefix);
                        });
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $counts = [
            UserStatus::Pending->value => User::where('role', UserRole::Student)->where('status', UserStatus::Pending)->count(),
            UserStatus::Rejected->value => User::where('role', UserRole::Student)->where('status', UserStatus::Rejected)->count(),
            UserStatus::Active->value => User::where('role', UserRole::Student)->where('status', UserStatus::Active)->count(),
        ];

        return view('admin.verifications.index', [
            'profiles' => $profiles,
            'status' => $status,
            'search' => $search,
            'counts' => $counts,
        ]);
    }

    public function show(StudentProfile $studentProfile): View
    {
        $studentProfile->load(['user.storageQuota', 'verifier']);

        return view('admin.verifications.show', [
            'profile' => $studentProfile,
        ]);
    }

    public function showKtm(StudentProfile $studentProfile, FileStorageService $fileStorage): StreamedResponse
    {
        return $fileStorage->stream($studentProfile->ktm_path);
    }

    public function approve(
        Request $request,
        StudentProfile $studentProfile,
        VerificationService $verificationService,
    ): RedirectResponse {
        $verificationService->approveStudent(
            profile: $studentProfile,
            admin: $request->user(),
            request: $request,
        );

        return redirect()
            ->route('admin.verifications.index', ['status' => UserStatus::Pending->value])
            ->with('success', "Akun {$studentProfile->user->name} (NIM {$studentProfile->nim}) berhasil disetujui dan kuota awal telah diaktifkan.");
    }

    public function reject(
        VerifyStudentRequest $request,
        StudentProfile $studentProfile,
        VerificationService $verificationService,
    ): RedirectResponse {
        $verificationService->rejectStudent(
            profile: $studentProfile,
            admin: $request->user(),
            note: $request->validated('verification_note'),
            request: $request,
        );

        return redirect()
            ->route('admin.verifications.index', ['status' => UserStatus::Pending->value])
            ->with('success', "Verifikasi {$studentProfile->user->name} (NIM {$studentProfile->nim}) telah ditolak dengan alasan tercatat.");
    }
}
