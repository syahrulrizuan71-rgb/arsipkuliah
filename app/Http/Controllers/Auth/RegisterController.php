<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\VerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request, VerificationService $verificationService): RedirectResponse
    {
        $user = $verificationService->registerStudent(
            data: $request->validated(),
            ktmFile: $request->file('ktm'),
            request: $request,
        );

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('verification.notice')
            ->with('success', 'Pendaftaran berhasil dikirim. Akun Anda sedang menunggu verifikasi Administrator.');
    }
}
