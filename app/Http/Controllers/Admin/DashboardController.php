<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArchiveVisibility;
use App\Enums\ModerationStatus;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\Archive;
use App\Models\Category;
use App\Models\Report;
use App\Models\StorageQuota;
use App\Models\StudentProfile;
use App\Models\User;
use App\Support\ByteFormatter;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $pendingVerificationsCount = User::where('role', UserRole::Student)
            ->where('status', UserStatus::Pending)
            ->count();

        $activeStudentsCount = User::where('role', UserRole::Student)
            ->where('status', UserStatus::Active)
            ->count();

        $totalUsedStorageBytes = (int) StorageQuota::sum('used_bytes');
        $totalAllocatedQuotaBytes = (int) StorageQuota::sum('quota_bytes');
        $storageUsagePercent = $totalAllocatedQuotaBytes > 0
            ? min(100, (int) round(($totalUsedStorageBytes / $totalAllocatedQuotaBytes) * 100))
            : 0;

        $pendingReportsCount = Report::where('status', ReportStatus::Pending)->count();

        $totalArchivesCount = Archive::count();
        $publicArchivesCount = Archive::where('visibility', ArchiveVisibility::Public->value)
            ->where('moderation_status', '!=', ModerationStatus::Unpublished->value)
            ->whereHas('user', fn ($q) => $q->where('status', UserStatus::Active->value))
            ->count();
        $privateArchivesCount = max(0, $totalArchivesCount - $publicArchivesCount);

        // 6-month upload trend (database-agnostic for MySQL & SQLite)
        $indonesianMonths = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $windowStart = now()->startOfMonth()->subMonths(5);
        $monthlyBuckets = [];
        for ($i = 0; $i < 6; $i++) {
            $month = $windowStart->copy()->addMonths($i);
            $key = $month->format('Y-m');
            $monthlyBuckets[$key] = [
                'label' => $indonesianMonths[$month->month].' '.$month->format('y'),
                'public' => 0,
                'private' => 0,
            ];
        }

        $recentUploads = Archive::query()
            ->where('created_at', '>=', $windowStart)
            ->get(['created_at', 'visibility']);

        foreach ($recentUploads as $item) {
            $key = $item->created_at?->format('Y-m');
            if ($key !== null && isset($monthlyBuckets[$key])) {
                if ($item->visibility === ArchiveVisibility::Public) {
                    $monthlyBuckets[$key]['public']++;
                } else {
                    $monthlyBuckets[$key]['private']++;
                }
            }
        }

        $uploadTrendChart = [
            'labels' => array_values(array_column($monthlyBuckets, 'label')),
            'publicSeries' => array_values(array_column($monthlyBuckets, 'public')),
            'privateSeries' => array_values(array_column($monthlyBuckets, 'private')),
        ];

        // Category distribution (aggregate counts only, TailwindAdmin chart palette)
        $categoryPalette = ['#5d87ff', '#49beff', '#13deb9', '#f6b51e', '#8754ec', '#ef4444'];
        $categoryRows = Category::where('is_active', true)
            ->withCount('archives')
            ->orderBy('sort_order')
            ->get()
            ->values();

        $categoryDistribution = $categoryRows->map(function (Category $category, int $index) use ($categoryPalette): array {
            return [
                'name' => $category->name,
                'count' => (int) $category->archives_count,
                'color' => $categoryPalette[$index % count($categoryPalette)],
            ];
        })->all();

        $recentPendingProfiles = StudentProfile::with('user')
            ->whereHas('user', function ($query): void {
                $query->where('role', UserRole::Student)
                    ->where('status', UserStatus::Pending);
            })
            ->latest()
            ->limit(5)
            ->get();

        $recentPendingReports = Report::with(['archive' => fn ($q) => $q->withTrashed()->with('user'), 'reporter'])
            ->where('status', ReportStatus::Pending->value)
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'pendingVerificationsCount' => $pendingVerificationsCount,
            'activeStudentsCount' => $activeStudentsCount,
            'totalUsedStorageFormatted' => ByteFormatter::format($totalUsedStorageBytes),
            'totalAllocatedQuotaFormatted' => ByteFormatter::format($totalAllocatedQuotaBytes),
            'storageUsagePercent' => $storageUsagePercent,
            'pendingReportsCount' => $pendingReportsCount,
            'totalArchivesCount' => $totalArchivesCount,
            'publicArchivesCount' => $publicArchivesCount,
            'privateArchivesCount' => $privateArchivesCount,
            'uploadTrendChart' => $uploadTrendChart,
            'categoryDistribution' => $categoryDistribution,
            'recentPendingProfiles' => $recentPendingProfiles,
            'recentPendingReports' => $recentPendingReports,
        ]);
    }
}
