<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResubmitVerificationRequest;
use App\Services\VerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class VerificationNoticeController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user()->load('studentProfile');

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->status === UserStatus::Inactive) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->with('error', 'Akun Anda sedang dinonaktifkan oleh Administrator. Silakan hubungi pihak kampus.');
        }

        if ($user->isActive()) {
            return redirect()->route('student.dashboard');
        }

        return view('auth.verification-notice', [
            'user' => $user,
            'profile' => $user->studentProfile,
        ]);
    }

    public function resubmit(
        ResubmitVerificationRequest $request,
        VerificationService $verificationService,
    ): RedirectResponse {
        $verificationService->resubmitVerification(
            user: $request->user(),
            data: $request->validated(),
            ktmFile: $request->file('ktm'),
            request: $request,
        );

        return redirect()
            ->route('verification.notice')
            ->with('success', 'Data verifikasi berhasil dikirim ulang. Mohon tunggu peninjauan Administrator.');
    }
}
