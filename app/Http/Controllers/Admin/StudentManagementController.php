<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArchiveVisibility;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateQuotaRequest;
use App\Http\Requests\Admin\UpdateStudentStatusRequest;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\AdminStudentService;
use App\Services\StorageQuotaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentManagementController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');
        $studyProgram = trim((string) $request->query('study_program', ''));

        $allowedStatuses = array_merge(['all'], UserStatus::values());
        if (! in_array($status, $allowedStatuses, true)) {
            $status = 'all';
        }

        $students = User::query()
            ->where('role', UserRole::Student->value)
            ->with(['studentProfile', 'storageQuota'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($studyProgram !== '', function ($q) use ($studyProgram): void {
                $q->whereHas('studentProfile', fn ($sub) => $sub->where('study_program', $studyProgram));
            })
            ->when($search !== '', function ($q) use ($search): void {
                $prefix = "{$search}%";

                $q->where(function ($sub) use ($prefix): void {
                    $sub->where('name', 'like', $prefix)
                        ->orWhere('email', 'like', $prefix)
                        ->orWhereHas('studentProfile', function ($p) use ($prefix): void {
                            $p->where('nim', 'like', $prefix)
                                ->orWhere('study_program', 'like', $prefix);
                        });
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $studyPrograms = StudentProfile::query()
            ->select('study_program')
            ->distinct()
            ->orderBy('study_program')
            ->pluck('study_program');

        return view('admin.students.index', [
            'students' => $students,
            'studyPrograms' => $studyPrograms,
            'filters' => [
                'q' => $search,
                'status' => $status,
                'study_program' => $studyProgram,
            ],
        ]);
    }

    public function show(User $user, StorageQuotaService $quotaService): View
    {
        if ($user->role !== UserRole::Student) {
            abort(404);
        }

        $user->load(['studentProfile.verifier', 'storageQuota']);

        $quotaSummary = $quotaService->summarize($user->storageQuota);

        // Strictly aggregate counts only — Admin never views private archive listings/contents (D06)
        $activeArchivesCount = $user->archives()->count();
        $publicArchivesCount = $user->archives()->where('visibility', ArchiveVisibility::Public->value)->count();
        $trashedArchivesCount = $user->archives()->onlyTrashed()->count();

        return view('admin.students.show', [
            'student' => $user,
            'profile' => $user->studentProfile,
            'quotaSummary' => $quotaSummary,
            'quotaMb' => max(1, (int) round($quotaSummary['quota_bytes'] / (1024 * 1024))),
            'stats' => [
                'active_archives' => $activeArchivesCount,
                'public_archives' => $publicArchivesCount,
                'trashed_archives' => $trashedArchivesCount,
            ],
        ]);
    }

    public function updateStatus(
        UpdateStudentStatusRequest $request,
        User $user,
        AdminStudentService $studentService,
    ): RedirectResponse {
        $newStatus = UserStatus::from((string) $request->validated('status'));

        $studentService->toggleStatus(
            student: $user,
            newStatus: $newStatus,
            admin: $request->user(),
            request: $request,
        );

        $message = $newStatus === UserStatus::Active
            ? "Akun {$user->name} telah diaktifkan kembali."
            : "Akun {$user->name} telah dinonaktifkan. Arsip publik miliknya kini disembunyikan dari Katalog Publik.";

        return redirect()
            ->route('admin.students.show', $user)
            ->with('success', $message);
    }

    public function updateQuota(
        UpdateQuotaRequest $request,
        User $user,
        AdminStudentService $studentService,
    ): RedirectResponse {
        $quota = $studentService->updateQuota(
            student: $user,
            newQuotaBytes: $request->quotaBytes(),
            admin: $request->user(),
            request: $request,
        );

        $mb = (int) $request->validated('quota_mb');
        $message = "Kuota penyimpanan {$user->name} berhasil diubah menjadi {$mb} MB.";

        if ($quota->used_bytes > $quota->quota_bytes) {
            $message .= ' Arsip lama tetap dipertahankan, namun mahasiswa tidak dapat mengunggah file baru hingga pemakaian di bawah batas baru.';
        }

        return redirect()
            ->route('admin.students.show', $user)
            ->with('success', $message);
    }

    public function resetPassword(
        Request $request,
        User $user,
        AdminStudentService $studentService,
    ): RedirectResponse {
        $temporaryPassword = $studentService->resetPassword(
            student: $user,
            admin: $request->user(),
            request: $request,
        );

        return redirect()
            ->route('admin.students.show', $user)
            ->with('temporary_password', $temporaryPassword)
            ->with('success', "Kata sandi sementara untuk {$user->name} berhasil dibuat.");
    }
}
