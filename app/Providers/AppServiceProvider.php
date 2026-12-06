<?php

namespace App\Providers;

use App\Models\Archive;
use App\Models\Category;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use App\Policies\ArchivePolicy;
use App\Services\NotificationSummaryService;
use App\Services\StorageQuotaService;
use App\Support\ByteFormatter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as BladeView;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(
        StorageQuotaService $quotaService,
        NotificationSummaryService $notificationSummary,
    ): void {
        Gate::policy(Archive::class, ArchivePolicy::class);

        RateLimiter::for('archive-upload', function (Request $request): Limit {
            return Limit::perMinute(20)->by((string) ($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('archive-report', function (Request $request): Limit {
            return Limit::perMinute(10)->by((string) ($request->user()?->id ?: $request->ip()));
        });

        View::composer('layouts.student', function (BladeView $view) use ($quotaService, $notificationSummary): void {
            $authUser = Auth::user();
            $user = $authUser instanceof User
                ? $authUser->loadMissing(['studentProfile', 'storageQuota'])
                : null;
            $summary = $quotaService->summarize($user?->storageQuota);
            $notifSummary = $notificationSummary->forStudent($user);
            $isAppShell = request()->header('X-App-Shell') === '1';

            $view->with([
                'sidebarUser' => $user,
                'sidebarUnreadReportRepliesCount' => $notifSummary['unread_replies_count'],
                'studentNotifSummary' => $notifSummary,
                'uploadCategories' => $isAppShell ? collect() : Category::where('is_active', true)->orderBy('sort_order')->get(),
                'uploadSubjects' => $isAppShell ? collect() : Subject::where('is_active', true)->orderBy('name')->get(),
                'uploadSemesters' => $isAppShell ? collect() : Semester::where('is_active', true)->orderBy('order_number')->get(),
                'sidebarQuota' => [
                    'used_bytes' => $summary['used_bytes'],
                    'quota_bytes' => $summary['quota_bytes'],
                    'remaining_bytes' => $summary['remaining_bytes'],
                    'used_formatted' => $summary['used_formatted'],
                    'quota_formatted' => $summary['quota_formatted'],
                    'remaining_formatted' => $summary['remaining_formatted'],
                    'percentage' => $summary['percentage_rounded'],
                    'bar_color' => $summary['bar_color'],
                ],
            ]);
        });

        View::composer('layouts.admin', function (BladeView $view) use ($notificationSummary): void {
            $notifSummary = $notificationSummary->forAdmin();

            $view->with([
                'sidebarAdmin' => Auth::user(),
                'sidebarPendingVerificationsCount' => $notifSummary['pending_verifications'],
                'sidebarPendingReportsCount' => $notifSummary['pending_reports'],
                'adminNotifSummary' => $notifSummary,
            ]);
        });

        View::composer([
            'welcome',
            'auth.login',
            'auth.register',
            'components.upload-archive-modal',
            'student.archives.edit',
            'admin.verifications.show',
        ], function (BladeView $view) use ($quotaService): void {
            $defaultQuotaBytes = $quotaService->getDefaultQuotaBytes();
            $maxFileBytes = $quotaService->getMaxFileSizeBytes();
            $allowedExtensions = $quotaService->getAllowedExtensions();

            $view->with([
                'systemDefaultQuotaLabel' => ByteFormatter::format($defaultQuotaBytes),
                'systemMaxFileSizeBytes' => $maxFileBytes,
                'systemMaxFileSizeLabel' => ByteFormatter::format($maxFileBytes),
                'systemAllowedAcceptAttribute' => implode(',', array_map(
                    static fn (string $ext): string => '.'.$ext,
                    $allowedExtensions,
                )),
                'systemAllowedExtensionsDisplay' => strtoupper(implode(', ', $allowedExtensions)),
            ]);
        });
    }
}
