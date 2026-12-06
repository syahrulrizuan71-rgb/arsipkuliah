<?php

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->status === UserStatus::Inactive) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->with('error', 'Akun Anda sedang dinonaktifkan oleh Administrator. Silakan hubungi pihak kampus.');
        }

        if ($user->status === UserStatus::Pending || $user->status === UserStatus::Rejected) {
            return redirect()->route('verification.notice');
        }

        if ($user->status !== UserStatus::Active) {
            abort(403, 'Status akun Anda tidak mengizinkan akses ke halaman ini.');
        }

        return $next($request);
    }
}
