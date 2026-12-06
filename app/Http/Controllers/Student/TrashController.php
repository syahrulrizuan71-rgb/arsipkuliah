<?php

namespace App\Http\Controllers\Student;

use App\Enums\ModerationStatus;
use App\Http\Controllers\Controller;
use App\Models\Archive;
use App\Services\ArchiveService;
use App\Services\StorageQuotaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TrashController extends Controller
{
    public function index(Request $request, StorageQuotaService $quotaService): View
    {
        $user = $request->user();
        $retentionDays = $quotaService->getTrashRetentionDays();

        $trashedArchives = Archive::onlyTrashed()
            ->where('user_id', $user->id)
            ->with(['category', 'subject', 'semester'])
            ->orderByDesc('deleted_at')
            ->paginate(10)
            ->withQueryString();

        $deletableCount = Archive::onlyTrashed()
            ->where('user_id', $user->id)
            ->where('moderation_status', '!=', ModerationStatus::UnderReview->value)
            ->count();

        return view('student.trash.index', [
            'archives' => $trashedArchives,
            'retentionDays' => $retentionDays,
            'deletableCount' => $deletableCount,
        ]);
    }

    public function restore(
        Request $request,
        Archive $archive,
        ArchiveService $archiveService,
    ): RedirectResponse {
        Gate::authorize('restore', $archive);

        $archiveService->restoreFromTrash(
            archive: $archive,
            actor: $request->user(),
            request: $request,
        );

        return redirect()
            ->route('student.trash.index')
            ->with('success', "Arsip \"{$archive->title}\" berhasil dipulihkan ke Arsip Saya.");
    }

    public function forceDelete(
        Request $request,
        Archive $archive,
        ArchiveService $archiveService,
    ): RedirectResponse {
        if (! $archive->trashed()) {
            abort(404);
        }

        Gate::authorize('forceDelete', $archive);

        $title = $archive->title;

        $archiveService->permanentDelete(
            archive: $archive,
            actor: $request->user(),
            request: $request,
        );

        return redirect()
            ->route('student.trash.index')
            ->with('success', "Arsip \"{$title}\" telah dihapus permanen dan kuota penyimpanan diperbarui.");
    }

    public function empty(Request $request, ArchiveService $archiveService): RedirectResponse
    {
        $deletedCount = $archiveService->emptyTrash(
            user: $request->user(),
            request: $request,
        );

        if ($deletedCount === 0) {
            return redirect()
                ->route('student.trash.index')
                ->with('error', 'Tidak ada arsip di Sampah yang dapat dihapus permanen.');
        }

        return redirect()
            ->route('student.trash.index')
            ->with('success', "{$deletedCount} arsip di Sampah telah dihapus permanen dan kuota penyimpanan diperbarui.");
    }
}
