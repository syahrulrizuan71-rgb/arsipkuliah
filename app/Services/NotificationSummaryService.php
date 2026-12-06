<?php

namespace App\Services;

use App\Enums\ModerationStatus;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Archive;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

class NotificationSummaryService
{
    /**
     * Build the lightweight notification queue summary for the Admin panel.
     *
     * @return array{
     *     pending_verifications: int,
     *     pending_reports: int,
     *     total: int
     * }
     */
    public function forAdmin(): array
    {
        $pendingVerifications = User::where('role', UserRole::Student->value)
            ->where('status', UserStatus::Pending->value)
            ->count();

        $pendingReports = Report::where('status', ReportStatus::Pending->value)->count();

        return [
            'pending_verifications' => $pendingVerifications,
            'pending_reports' => $pendingReports,
            'total' => $pendingVerifications + $pendingReports,
        ];
    }

    /**
     * Count unread admin report replies for a student since their last visit to Laporan Saya.
     */
    public function unreadReportRepliesCount(User $user): int
    {
        return $this->unreadReportRepliesQuery($user)->count();
    }

    /**
     * Build the lightweight notification summary for the Student bell & sidebar.
     *
     * @return array{
     *     unread_replies_count: int,
     *     moderated_archives_count: int,
     *     total: int,
     *     replies: list<array{id: int, status_label: string, admin_note: string, time_human: string, url: string}>,
     *     moderated_archives: list<array{uuid: string, title: string, is_unpublished: bool, status_label: string, moderation_note: ?string, time_human: string, url: string}>
     * }
     */
    public function forStudent(?User $user): array
    {
        if ($user === null) {
            return [
                'unread_replies_count' => 0,
                'moderated_archives_count' => 0,
                'total' => 0,
                'replies' => [],
                'moderated_archives' => [],
            ];
        }

        $unreadQuery = $this->unreadReportRepliesQuery($user);
        $unreadRepliesCount = (clone $unreadQuery)->count();

        $replies = [];
        if ($unreadRepliesCount > 0) {
            $replies = $unreadQuery
                ->select(['id', 'status', 'admin_note', 'handled_at'])
                ->latest('handled_at')
                ->limit(3)
                ->get()
                ->map(static fn (Report $reply): array => [
                    'id' => (int) $reply->id,
                    'status_label' => $reply->status->label(),
                    'admin_note' => $reply->admin_note ?: 'Klik untuk melihat rincian keputusan Administrator.',
                    'time_human' => $reply->handled_at?->diffForHumans() ?? '',
                    'url' => route('student.settings', ['tab' => 'reports']),
                ])
                ->values()
                ->all();
        }

        $moderatedArchives = Archive::where('user_id', $user->id)
            ->whereIn('moderation_status', [
                ModerationStatus::UnderReview->value,
                ModerationStatus::Unpublished->value,
            ])
            ->select(['id', 'uuid', 'title', 'moderation_status', 'moderation_note', 'updated_at'])
            ->latest('updated_at')
            ->limit(3)
            ->get()
            ->map(static fn (Archive $archive): array => [
                'uuid' => (string) $archive->uuid,
                'title' => (string) $archive->title,
                'is_unpublished' => $archive->moderation_status === ModerationStatus::Unpublished,
                'status_label' => $archive->moderation_status === ModerationStatus::Unpublished
                    ? 'Arsip Di-unpublish'
                    : 'Arsip Ditinjau Admin',
                'moderation_note' => $archive->moderation_note,
                'time_human' => $archive->updated_at?->diffForHumans() ?? '',
                'url' => route('student.archives.show', $archive),
            ])
            ->values()
            ->all();

        $moderatedCount = count($moderatedArchives);

        return [
            'unread_replies_count' => $unreadRepliesCount,
            'moderated_archives_count' => $moderatedCount,
            'total' => $unreadRepliesCount + $moderatedCount,
            'replies' => $replies,
            'moderated_archives' => $moderatedArchives,
        ];
    }

    /**
     * Base query for resolved reports submitted by the given student not yet acknowledged.
     *
     * @return Builder<Report>
     */
    private function unreadReportRepliesQuery(User $user): Builder
    {
        $seenAt = Cache::get("student_reports_seen_at:{$user->id}");

        return Report::where('reporter_id', $user->id)
            ->where('status', '!=', ReportStatus::Pending->value)
            ->whereNotNull('handled_at')
            ->when(is_string($seenAt) && $seenAt !== '', fn ($q) => $q->where('handled_at', '>', $seenAt));
    }
}
