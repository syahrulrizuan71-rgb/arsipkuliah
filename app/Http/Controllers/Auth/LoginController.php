<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, ActivityLogService $activityLog): RedirectResponse
    {
        $request->ensureIsNotRateLimited();

        $identifier = (string) $request->validated('identifier');
        $password = (string) $request->validated('password');

        $user = $this->findUserByIdentifier($identifier);

        if (! $user || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($request->throttleKey(), LoginRequest::DECAY_SECONDS);

            throw ValidationException::withMessages([
                'identifier' => 'Email/NIM atau password yang Anda masukkan salah.',
            ]);
        }

        if ($user->status === UserStatus::Inactive) {
            RateLimiter::clear($request->throttleKey());

            throw ValidationException::withMessages([
                'identifier' => 'Akun Anda sedang dinonaktifkan oleh Administrator. Silakan hubungi pihak kampus.',
            ]);
        }

        Auth::login($user, $request->boolean('remember'));
        RateLimiter::clear($request->throttleKey());
        $request->session()->regenerate();

        $activityLog->record(
            user: $user,
            action: 'user.logged_in',
            description: "{$user->name} masuk ke sistem.",
            subject: $user,
            metadata: ['role' => $user->role->value],
            request: $request,
        );

        $welcomeMessage = "Selamat datang, {$user->name}!";

        if ($user->isAdmin()) {
            return redirect()
                ->intended(route('admin.dashboard'))
                ->with('success', $welcomeMessage);
        }

        if ($user->isActive()) {
            return redirect()
                ->intended(route('student.dashboard'))
                ->with('success', $welcomeMessage);
        }

        return redirect()
            ->route('verification.notice')
            ->with('success', $welcomeMessage);
    }

    private function findUserByIdentifier(string $identifier): ?User
    {
        if (filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false) {
            return User::where('email', strtolower($identifier))->first();
        }

        return User::whereHas('studentProfile', function ($query) use ($identifier): void {
            $query->where('nim', $identifier);
        })->first();
    }
}
