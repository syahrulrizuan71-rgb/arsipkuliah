<?php

namespace App\Services;

use App\Enums\ArchiveVisibility;
use App\Enums\ModerationStatus;
use App\Enums\ReportStatus;
use App\Exceptions\DuplicateReportException;
use App\Models\Archive;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ModerationService
{
    public const REASON_LABELS = [
        'spam' => 'Spam',
        'inappropriate' => 'Konten Tidak Pantas',
        'plagiarism' => 'Plagiarisme / Hak Cipta',
        'wrong_info' => 'Informasi Keliru',
        'other' => 'Lainnya',
    ];

    public function __construct(
        private readonly ActivityLogService $activityLog,
    ) {}

    /**
     * Submit a student report on a public archive and lock its moderation status to under_review.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws DuplicateReportException
     */
    public function submitReport(User $reporter, Archive $archive, array $data, ?Request $request = null): Report
    {
        return DB::transaction(function () use ($reporter, $archive, $data, $request): Report {
            $alreadyPending = Report::where('archive_id', $archive->id)
                ->where('reporter_id', $reporter->id)
                ->where('status', ReportStatus::Pending->value)
                ->lockForUpdate()
                ->exists();

            if ($alreadyPending) {
                throw new DuplicateReportException(
                    'Anda sudah melaporkan arsip ini sebelumnya dan laporan Anda masih dalam peninjauan Administrator.'
                );
            }

            $report = Report::create([
                'archive_id' => $archive->id,
                'reporter_id' => $reporter->id,
                'reason_category' => (string) $data['reason_category'],
                'description' => filled($data['description'] ?? null) ? (string) $data['description'] : null,
                'status' => ReportStatus::Pending,
            ]);

            if ($archive->moderation_status !== ModerationStatus::UnderReview) {
                $archive->update([
                    'moderation_status' => ModerationStatus::UnderReview,
                ]);
            }

            $reasonLabel = self::REASON_LABELS[$report->reason_category] ?? $report->reason_category;

            $this->activityLog->record(
                user: $reporter,
                action: 'archive.reported',
                description: "Melaporkan arsip publik \"{$archive->title}\" ({$reasonLabel}).",
                subject: $archive,
                metadata: [
                    'uuid' => $archive->uuid,
                    'report_id' => $report->id,
                    'reason_category' => $report->reason_category,
                ],
                request: $request,
            );

            return $report;
        });
    }

    /**
     * Dismiss a report; restore archive moderation_status to normal if no other pending reports remain.
     */
    public function dismissReport(
        Report $report,
        User $admin,
        ?string $adminNote = null,
        ?Request $request = null,
    ): Report {
        return DB::transaction(function () use ($report, $admin, $adminNote, $request): Report {
            $cleanNote = filled($adminNote) ? trim((string) $adminNote) : null;

            $report->update([
                'status' => ReportStatus::Dismissed,
                'handled_by' => $admin->id,
                'handled_at' => now(),
                'admin_note' => $cleanNote,
            ]);

            $hasOtherPending = Report::where('archive_id', $report->archive_id)
                ->where('status', ReportStatus::Pending->value)
                ->exists();

            $archive = $report->archive()->withTrashed()->first();

            if (! $hasOtherPending && $archive && $archive->moderation_status === ModerationStatus::UnderReview) {
                $archive->update([
                    'moderation_status' => ModerationStatus::Normal,
                ]);
            }

            $this->activityLog->record(
                user: $admin,
                action: 'report.dismissed',
                description: 'Administrator menolak laporan pada arsip "'.($archive?->title ?? '#'.$report->archive_id).'".',
                subject: $report,
                metadata: [
                    'report_id' => $report->id,
                    'archive_id' => $report->archive_id,
                    'archive_uuid' => $archive?->uuid,
                    'admin_note' => $cleanNote,
                    'archive_restored_normal' => ! $hasOtherPending,
                ],
                request: $request,
            );

            return $report->fresh(['archive', 'reporter', 'handler']);
        });
    }

    /**
     * Unpublish a reported public archive, forcing it to private + unpublished with the owner-facing
     * moderation_note, while storing an automatic reporter-friendly follow-up message in reports.admin_note.
     */
    public function unpublishArchive(
        Report $report,
        User $admin,
        string $adminNote,
        ?Request $request = null,
    ): Report {
        return DB::transaction(function () use ($report, $admin, $adminNote, $request): Report {
            $ownerModerationNote = trim($adminNote);
            $reporterFeedback = "Terima kasih atas laporan Anda. Arsip telah ditindaklanjuti (ditarik dari Katalog Publik) oleh Administrator dengan alasan: {$ownerModerationNote}";
            $now = now();

            $report->update([
                'status' => ReportStatus::ActionTaken,
                'handled_by' => $admin->id,
                'handled_at' => $now,
                'admin_note' => $reporterFeedback,
            ]);

            Report::where('archive_id', $report->archive_id)
                ->where('id', '!=', $report->id)
                ->where('status', ReportStatus::Pending->value)
                ->update([
                    'status' => ReportStatus::ActionTaken->value,
                    'handled_by' => $admin->id,
                    'handled_at' => $now,
                    'admin_note' => $reporterFeedback,
                ]);

            $archive = $report->archive()->withTrashed()->firstOrFail();

            $archive->update([
                'visibility' => ArchiveVisibility::Private,
                'moderation_status' => ModerationStatus::Unpublished,
                'moderation_note' => $ownerModerationNote,
            ]);

            $this->activityLog->record(
                user: $admin,
                action: 'archive.unpublished',
                description: "Administrator menarik (Unpublish) arsip \"{$archive->title}\" dari Katalog Publik.",
                subject: $archive,
                metadata: [
                    'report_id' => $report->id,
                    'archive_id' => $archive->id,
                    'archive_uuid' => $archive->uuid,
                    'owner_id' => $archive->user_id,
                    'moderation_note' => $ownerModerationNote,
                    'admin_note' => $reporterFeedback,
                ],
                request: $request,
            );

            return $report->fresh(['archive', 'reporter', 'handler']);
        });
    }
}
