<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\UpdatePasswordRequest;
use App\Http\Requests\Student\UpdateProfileRequest;
use App\Models\ActivityLog;
use App\Models\Report;
use App\Services\FileStorageService;
use App\Services\ModerationService;
use App\Services\NotificationSummaryService;
use App\Services\ProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function edit(Request $request, NotificationSummaryService $notificationSummary): View
    {
        $user = $request->user()->load(['studentProfile', 'storageQuota']);
        $tab = $request->query('tab', 'profile');

        if (! in_array($tab, ['profile', 'activity', 'reports'], true)) {
            $tab = 'profile';
        }

        $seenKey = "student_reports_seen_at:{$user->id}";
        $previousSeenAt = Cache::get($seenKey);
        $unreadReportRepliesCount = $notificationSummary->unreadReportRepliesCount($user);

        if ($tab === 'reports') {
            $latestHandledAt = Report::where('reporter_id', $user->id)
                ->whereNotNull('handled_at')
                ->max('handled_at');

            $markSeenAt = now()->toDateTimeString();
            if (is_string($latestHandledAt) && $latestHandledAt > $markSeenAt) {
                $markSeenAt = $latestHandledAt;
            }

            Cache::forever($seenKey, $markSeenAt);
        }

        $activities = ActivityLog::where('user_id', $user->id)
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        $reports = Report::query()
            ->where('reporter_id', $user->id)
            ->with([
                'archive' => fn ($q) => $q->withTrashed()
                    ->select(['id', 'uuid', 'user_id', 'title', 'visibility', 'moderation_status', 'deleted_at'])
                    ->with('user:id,status'),
                'handler:id,name',
            ])
            ->latest()
            ->paginate(10, ['*'], 'reports_page')
            ->withQueryString();

        return view('student.settings', [
            'user' => $user,
            'profile' => $user->studentProfile,
            'tab' => $tab,
            'activities' => $activities,
            'reports' => $reports,
            'myReportsCount' => $reports->total(),
            'unreadReportRepliesCount' => $tab === 'reports' ? 0 : $unreadReportRepliesCount,
            'previousReportsSeenAt' => is_string($previousSeenAt) ? $previousSeenAt : null,
            'reasonLabels' => ModerationService::REASON_LABELS,
        ]);
    }

    public function update(UpdateProfileRequest $request, ProfileService $profileService): RedirectResponse
    {
        $profileService->updateProfile(
            user: $request->user(),
            data: $request->validated(),
            avatarFile: $request->file('avatar'),
            request: $request,
        );

        return redirect()
            ->route('student.settings', ['tab' => 'profile'])
            ->with('success', 'Profil Anda berhasil diperbarui.');
    }

    public function updatePassword(UpdatePasswordRequest $request, ProfileService $profileService): RedirectResponse
    {
        $profileService->updatePassword(
            user: $request->user(),
            newPassword: (string) $request->validated('password'),
            request: $request,
        );

        return redirect()
            ->route('student.settings', ['tab' => 'profile'])
            ->with('success', 'Password Anda berhasil diubah.');
    }

    public function avatar(Request $request, FileStorageService $fileStorage): StreamedResponse
    {
        $avatarPath = $request->user()?->avatar_path;

        if (blank($avatarPath)) {
            abort(404, 'Foto profil tidak ditemukan.');
        }

        return $fileStorage->stream($avatarPath);
    }
}
