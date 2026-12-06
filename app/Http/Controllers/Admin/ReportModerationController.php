<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ModerationStatus;
use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ModerateReportRequest;
use App\Models\Report;
use App\Services\ModerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportModerationController extends Controller
{
    public function index(Request $request): View
    {
        $allowedStatuses = ReportStatus::values();
        $status = (string) $request->query('status', ReportStatus::Pending->value);
        if (! in_array($status, $allowedStatuses, true)) {
            $status = ReportStatus::Pending->value;
        }

        $reports = Report::query()
            ->with([
                'archive' => fn ($q) => $q->withTrashed()->with(['user', 'category']),
                'reporter',
                'handler',
            ])
            ->where('status', $status)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $counts = [
            ReportStatus::Pending->value => Report::where('status', ReportStatus::Pending->value)->count(),
            ReportStatus::Dismissed->value => Report::where('status', ReportStatus::Dismissed->value)->count(),
            ReportStatus::ActionTaken->value => Report::where('status', ReportStatus::ActionTaken->value)->count(),
        ];

        return view('admin.reports.index', [
            'reports' => $reports,
            'status' => $status,
            'counts' => $counts,
            'reasonLabels' => ModerationService::REASON_LABELS,
        ]);
    }

    public function show(Report $report): View
    {
        $report->load([
            'archive' => fn ($q) => $q->withTrashed()->with(['user.studentProfile', 'category', 'subject', 'semester']),
            'reporter.studentProfile',
            'handler',
        ]);

        $archive = $report->archive;
        $canDownloadForReview = $archive !== null
            && ! $archive->trashed()
            && $archive->moderation_status === ModerationStatus::UnderReview;

        return view('admin.reports.show', [
            'report' => $report,
            'archive' => $archive,
            'canDownloadForReview' => $canDownloadForReview,
            'reasonLabels' => ModerationService::REASON_LABELS,
        ]);
    }

    public function moderate(
        ModerateReportRequest $request,
        Report $report,
        ModerationService $moderationService,
    ): RedirectResponse {
        if ($report->status !== ReportStatus::Pending) {
            return redirect()
                ->route('admin.reports.show', $report)
                ->with('error', 'Laporan ini sudah diselesaikan sebelumnya.');
        }

        $decision = (string) $request->validated('decision');
        $adminNote = $request->validated('admin_note');

        if ($decision === 'unpublish') {
            $moderationService->unpublishArchive(
                report: $report,
                admin: $request->user(),
                adminNote: (string) $adminNote,
                request: $request,
            );

            return redirect()
                ->route('admin.reports.index', ['status' => ReportStatus::Pending->value])
                ->with('success', 'Arsip telah di-Unpublish (dipaksa Privat) dan catatan moderasi disimpan.');
        }

        $moderationService->dismissReport(
            report: $report,
            admin: $request->user(),
            adminNote: $adminNote,
            request: $request,
        );

        return redirect()
            ->route('admin.reports.index', ['status' => ReportStatus::Pending->value])
            ->with('success', 'Laporan ditolak dan status arsip telah dikembalikan normal.');
    }
}
