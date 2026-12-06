<?php

namespace App\Http\Controllers\Student;

use App\Enums\ReportStatus;
use App\Exceptions\QuotaExceededException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\ReplaceArchiveFileRequest;
use App\Http\Requests\Student\StoreArchiveRequest;
use App\Http\Requests\Student\UpdateArchiveRequest;
use App\Models\Archive;
use App\Models\Category;
use App\Models\Semester;
use App\Models\Subject;
use App\Services\ArchivePreviewService;
use App\Services\ArchiveService;
use App\Services\StorageQuotaService;
use App\Support\ByteFormatter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ArchiveController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->filled('category_id') ? (int) $request->query('category_id') : null;
        $subjectId = $request->filled('subject_id') ? (int) $request->query('subject_id') : null;
        $semesterId = $request->filled('semester_id') ? (int) $request->query('semester_id') : null;

        $sort = Archive::normalizeSort($request->query('sort', 'latest'));

        $query = $user->archives()
            ->with(['category', 'subject', 'semester'])
            ->withExists([
                'favorites as is_favorited' => function ($q) use ($user): void {
                    $q->where('user_id', $user->id);
                },
            ])
            ->when($search !== '', function ($q) use ($search): void {
                $prefix = "{$search}%";

                $q->where(function ($subQuery) use ($prefix): void {
                    $subQuery->where('title', 'like', $prefix)
                        ->orWhere('custom_subject_name', 'like', $prefix)
                        ->orWhereHas('subject', function ($subjectQuery) use ($prefix): void {
                            $subjectQuery->where('name', 'like', $prefix)
                                ->orWhere('code', 'like', $prefix);
                        });
                });
            })
            ->when($categoryId !== null, fn ($q) => $q->where('category_id', $categoryId))
            ->when($subjectId !== null, fn ($q) => $q->where('subject_id', $subjectId))
            ->when($semesterId !== null, fn ($q) => $q->where('semester_id', $semesterId))
            ->applySort($sort);

        $archives = $query->paginate(10)->withQueryString();
        $hasAnyArchives = $user->archives()->exists();

        return view('student.archives.index', [
            'archives' => $archives,
            'hasAnyArchives' => $hasAnyArchives,
            'categories' => Category::where('is_active', true)->orderBy('sort_order')->get(),
            'subjects' => Subject::where('is_active', true)->orderBy('name')->get(),
            'semesters' => Semester::where('is_active', true)->orderBy('order_number')->get(),
            'filters' => [
                'q' => $search,
                'category_id' => $categoryId,
                'subject_id' => $subjectId,
                'semester_id' => $semesterId,
                'sort' => $sort,
            ],
        ]);
    }

    public function store(StoreArchiveRequest $request, ArchiveService $archiveService): RedirectResponse
    {
        try {
            $archiveService->create(
                user: $request->user(),
                data: $request->validated(),
                file: $request->file('file'),
                request: $request,
            );
        } catch (QuotaExceededException $exception) {
            return back()
                ->withInput()
                ->withErrors(['file' => $exception->getMessage()])
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('student.archives.index')
            ->with('success', 'Arsip berhasil diunggah dan tersimpan di ruang penyimpanan Anda.');
    }

    public function show(Request $request, Archive $archive, ArchivePreviewService $previewService): View|JsonResponse
    {
        Gate::authorize('view', $archive);

        $archive->load(['user.studentProfile', 'category', 'subject', 'semester']);
        $user = $request->user();
        $isFavorited = $archive->favorites()->where('user_id', $user->id)->exists();
        $canFavorite = $user->can('favorite', $archive);
        $canReport = $user->can('report', $archive);
        $canDownload = $user->can('download', $archive);
        $previewType = $previewService->previewType($archive->extension);
        $canPreview = $canDownload && $previewType !== 'none';
        $hasPendingReport = $canReport
            && $archive->reports()
                ->where('reporter_id', $user->id)
                ->where('status', ReportStatus::Pending->value)
                ->exists();

        if ($request->expectsJson()) {
            $profile = $archive->user?->studentProfile;
            $ownerMeta = $profile
                ? "{$profile->study_program} · Angkatan {$profile->cohort_year}"
                : '';

            return response()->json([
                'uuid' => $archive->uuid,
                'title' => $archive->title,
                'description' => $archive->description,
                'category_name' => $archive->category?->name ?? '-',
                'subject_name' => $archive->subject?->name ?? $archive->custom_subject_name ?? '-',
                'semester_name' => $archive->semester?->name ?? '-',
                'academic_year' => $archive->academic_year,
                'visibility' => $archive->visibility->value,
                'visibility_label' => $archive->visibility->label(),
                'allow_download' => $archive->allow_download,
                'moderation_status' => $archive->moderation_status->value,
                'moderation_status_label' => $archive->moderation_status->label(),
                'moderation_note' => $archive->moderation_note,
                'original_filename' => $archive->original_filename,
                'extension' => strtoupper($archive->extension),
                'mime_type' => $archive->mime_type,
                'file_size_formatted' => ByteFormatter::format($archive->file_size_bytes),
                'download_count' => $archive->download_count,
                'created_at_formatted' => $archive->created_at?->format('d M Y, H:i').' WIB',
                'updated_at_formatted' => $archive->updated_at?->format('d M Y, H:i').' WIB',
                'owner_name' => $archive->user?->name ?? '-',
                'owner_meta' => $ownerMeta,
                'is_owner' => $user->id === $archive->user_id,
                'is_favorited' => $isFavorited,
                'can_favorite' => $canFavorite,
                'can_report' => $canReport,
                'has_pending_report' => $hasPendingReport,
                'can_update' => $user->can('update', $archive),
                'can_delete' => $user->can('delete', $archive),
                'can_download' => $canDownload,
                'can_preview' => $canPreview,
                'preview_type' => $previewType,
                'preview_url' => route('student.archives.preview', $archive),
                'show_url' => route('student.archives.show', $archive),
                'edit_url' => route('student.archives.edit', $archive),
                'download_url' => route('student.archives.download', $archive),
                'destroy_url' => route('student.archives.destroy', $archive),
                'favorite_url' => route('student.archives.favorite.toggle', $archive),
                'report_url' => route('student.archives.report', $archive),
                'share_url' => route('student.archives.show', $archive),
            ]);
        }

        return view('student.archives.show', [
            'archive' => $archive,
            'isOwner' => $user->id === $archive->user_id,
            'isFavorited' => $isFavorited,
            'canFavorite' => $canFavorite,
            'canReport' => $canReport,
            'hasPendingReport' => $hasPendingReport,
            'canUpdate' => $user->can('update', $archive),
            'canDelete' => $user->can('delete', $archive),
            'canDownload' => $canDownload,
            'canPreview' => $canPreview,
            'previewType' => $previewType,
            'previewUrl' => route('student.archives.preview', $archive),
        ]);
    }

    public function edit(Request $request, Archive $archive, StorageQuotaService $quotaService): View
    {
        Gate::authorize('update', $archive);

        $archive->load(['category', 'subject', 'semester']);
        $quotaSummary = $quotaService->summarize($request->user()->storageQuota);

        return view('student.archives.edit', [
            'archive' => $archive,
            'categories' => Category::where('is_active', true)->orderBy('sort_order')->get(),
            'subjects' => Subject::where('is_active', true)->orderBy('name')->get(),
            'semesters' => Semester::where('is_active', true)->orderBy('order_number')->get(),
            'quotaSummary' => $quotaSummary,
        ]);
    }

    public function update(
        UpdateArchiveRequest $request,
        Archive $archive,
        ArchiveService $archiveService,
    ): RedirectResponse {
        Gate::authorize('update', $archive);

        $archiveService->updateMetadata(
            archive: $archive,
            data: $request->validated(),
            actor: $request->user(),
            request: $request,
        );

        return redirect()
            ->route('student.archives.show', $archive)
            ->with('success', 'Metadata arsip berhasil diperbarui.');
    }

    public function replaceFile(
        ReplaceArchiveFileRequest $request,
        Archive $archive,
        ArchiveService $archiveService,
    ): RedirectResponse {
        Gate::authorize('update', $archive);

        try {
            $archiveService->replaceFile(
                archive: $archive,
                newFile: $request->file('file'),
                actor: $request->user(),
                request: $request,
            );
        } catch (QuotaExceededException $exception) {
            return back()
                ->withErrors(['file' => $exception->getMessage()])
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('student.archives.edit', $archive)
            ->with('success', 'File arsip berhasil diganti dan pemakaian kuota telah diperbarui.');
    }

    public function preview(Archive $archive, ArchivePreviewService $previewService): StreamedResponse|JsonResponse
    {
        Gate::authorize('download', $archive);

        $previewType = $previewService->previewType($archive->extension);

        return match ($previewType) {
            'text' => response()->json($previewService->readTextPreview($archive->file_path, $archive->storage_disk)),
            'zip' => response()->json($previewService->inspectZipEntries($archive->file_path, $archive->storage_disk)),
            'pdf', 'image', 'docx', 'xlsx' => $previewService->streamInline(
                path: $archive->file_path,
                originalFilename: $archive->original_filename,
                extension: $archive->extension,
                disk: $archive->storage_disk,
            ),
            default => response()->json([
                'supported' => false,
                'message' => 'Format file ini belum mendukung pratinjau langsung di browser.',
            ], 415),
        };
    }

    public function download(Archive $archive, ArchiveService $archiveService): StreamedResponse
    {
        Gate::authorize('download', $archive);

        return $archiveService->download($archive);
    }

    public function destroy(
        Request $request,
        Archive $archive,
        ArchiveService $archiveService,
    ): RedirectResponse {
        Gate::authorize('delete', $archive);

        $archiveService->moveToTrash(
            archive: $archive,
            actor: $request->user(),
            request: $request,
        );

        return redirect()
            ->route('student.archives.index')
            ->with('success', 'Arsip dipindahkan ke Sampah.');
    }
}
