<?php

namespace App\Services;

use App\Enums\ArchiveVisibility;
use App\Enums\ModerationStatus;
use App\Models\Archive;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ArchiveService
{
    public function __construct(
        private readonly FileStorageService $fileStorage,
        private readonly StorageQuotaService $quotaService,
        private readonly ActivityLogService $activityLog,
    ) {}

    /**
     * Upload a new archive with row-locked quota enforcement and anti-orphan rollback.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data, UploadedFile $file, ?Request $request = null): Archive
    {
        $uuid = Str::uuid()->toString();
        $directory = "archives/{$user->id}/".now()->format('Y');

        $stored = $this->fileStorage->store($file, $directory, FileStorageService::PRIVATE_DISK, $uuid);
        $storedPath = $stored['file_path'];

        try {
            return DB::transaction(function () use ($user, $data, $file, $uuid, $stored, $request): Archive {
                $quota = $this->quotaService->lockQuotaForUser($user);
                $this->quotaService->allocate($quota, $stored['file_size_bytes']);

                [$subjectId, $customSubjectName] = $this->resolveSubjectFields($data);
                $visibility = ArchiveVisibility::from((string) ($data['visibility'] ?? ArchiveVisibility::Private->value));
                $allowDownload = array_key_exists('allow_download', $data)
                    ? (bool) $data['allow_download']
                    : true;

                $archive = Archive::create([
                    'uuid' => $uuid,
                    'user_id' => $user->id,
                    'category_id' => (int) $data['category_id'],
                    'subject_id' => $subjectId,
                    'custom_subject_name' => $customSubjectName,
                    'semester_id' => (int) $data['semester_id'],
                    'academic_year' => (string) $data['academic_year'],
                    'title' => (string) $data['title'],
                    'description' => filled($data['description'] ?? null) ? (string) $data['description'] : null,
                    'visibility' => $visibility,
                    'allow_download' => $allowDownload,
                    'moderation_status' => ModerationStatus::Normal,
                    'original_filename' => $file->getClientOriginalName(),
                    'stored_filename' => $stored['stored_filename'],
                    'storage_disk' => $stored['storage_disk'],
                    'file_path' => $stored['file_path'],
                    'mime_type' => $stored['mime_type'],
                    'extension' => $stored['extension'],
                    'file_size_bytes' => $stored['file_size_bytes'],
                    'download_count' => 0,
                ]);

                $this->activityLog->record(
                    user: $user,
                    action: 'archive.uploaded',
                    description: "Mengunggah arsip \"{$archive->title}\".",
                    subject: $archive,
                    metadata: [
                        'uuid' => $archive->uuid,
                        'file_size_bytes' => $archive->file_size_bytes,
                        'extension' => $archive->extension,
                        'visibility' => $archive->visibility->value,
                    ],
                    request: $request,
                );

                return $archive->load(['category', 'subject', 'semester']);
            });
        } catch (Throwable $exception) {
            $this->fileStorage->delete($storedPath, $stored['storage_disk']);

            throw $exception;
        }
    }

    /**
     * Update archive metadata and log visibility changes separately if changed.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateMetadata(Archive $archive, array $data, User $actor, ?Request $request = null): Archive
    {
        return DB::transaction(function () use ($archive, $data, $actor, $request): Archive {
            $oldVisibility = $archive->visibility;
            $newVisibility = ArchiveVisibility::from((string) ($data['visibility'] ?? $oldVisibility->value));

            [$subjectId, $customSubjectName] = $this->resolveSubjectFields($data);
            $allowDownload = array_key_exists('allow_download', $data)
                ? (bool) $data['allow_download']
                : $archive->allow_download;

            $archive->update([
                'category_id' => (int) $data['category_id'],
                'subject_id' => $subjectId,
                'custom_subject_name' => $customSubjectName,
                'semester_id' => (int) $data['semester_id'],
                'academic_year' => (string) $data['academic_year'],
                'title' => (string) $data['title'],
                'description' => filled($data['description'] ?? null) ? (string) $data['description'] : null,
                'visibility' => $newVisibility,
                'allow_download' => $allowDownload,
            ]);

            $this->activityLog->record(
                user: $actor,
                action: 'archive.updated',
                description: "Memperbarui metadata arsip \"{$archive->title}\".",
                subject: $archive,
                metadata: [
                    'uuid' => $archive->uuid,
                    'visibility' => $newVisibility->value,
                    'allow_download' => $allowDownload,
                ],
                request: $request,
            );

            if ($oldVisibility !== $newVisibility) {
                $this->activityLog->record(
                    user: $actor,
                    action: 'archive.visibility_changed',
                    description: "Mengubah visibilitas arsip \"{$archive->title}\" dari {$oldVisibility->label()} menjadi {$newVisibility->label()}.",
                    subject: $archive,
                    metadata: [
                        'uuid' => $archive->uuid,
                        'from' => $oldVisibility->value,
                        'to' => $newVisibility->value,
                    ],
                    request: $request,
                );
            }

            return $archive->fresh(['category', 'subject', 'semester']);
        });
    }

    /**
     * Replace an archive's physical file with delta quota enforcement (FR-12).
     * Old file is deleted strictly after transaction commits; new file is cleaned up on failure.
     */
    public function replaceFile(Archive $archive, UploadedFile $newFile, User $actor, ?Request $request = null): Archive
    {
        $oldPath = $archive->file_path;
        $oldDisk = $archive->storage_disk ?: FileStorageService::PRIVATE_DISK;
        $oldSize = (int) $archive->file_size_bytes;
        $oldExtension = $archive->extension;

        $directory = "archives/{$archive->user_id}/".now()->format('Y');
        $stored = $this->fileStorage->store($newFile, $directory);
        $newPath = $stored['file_path'];

        try {
            $updated = DB::transaction(function () use ($archive, $newFile, $stored, $oldSize, $oldExtension, $actor, $request): Archive {
                $owner = $archive->user()->firstOrFail();
                $quota = $this->quotaService->lockQuotaForUser($owner);
                $this->quotaService->adjustDelta($quota, $oldSize, $stored['file_size_bytes']);

                $archive->update([
                    'original_filename' => $newFile->getClientOriginalName(),
                    'stored_filename' => $stored['stored_filename'],
                    'storage_disk' => $stored['storage_disk'],
                    'file_path' => $stored['file_path'],
                    'mime_type' => $stored['mime_type'],
                    'extension' => $stored['extension'],
                    'file_size_bytes' => $stored['file_size_bytes'],
                ]);

                $this->activityLog->record(
                    user: $actor,
                    action: 'archive.file_replaced',
                    description: "Mengganti file pada arsip \"{$archive->title}\".",
                    subject: $archive,
                    metadata: [
                        'uuid' => $archive->uuid,
                        'old_size_bytes' => $oldSize,
                        'new_size_bytes' => $stored['file_size_bytes'],
                        'delta_bytes' => $stored['file_size_bytes'] - $oldSize,
                        'old_extension' => $oldExtension,
                        'new_extension' => $stored['extension'],
                    ],
                    request: $request,
                );

                return $archive->fresh(['category', 'subject', 'semester']);
            });
        } catch (Throwable $exception) {
            $this->fileStorage->delete($newPath, $stored['storage_disk']);

            throw $exception;
        }

        if ($oldPath !== $newPath) {
            $this->fileStorage->delete($oldPath, $oldDisk);
        }

        return $updated;
    }

    /**
     * Soft-delete an archive into Trash without reducing quota or removing physical file.
     */
    public function moveToTrash(Archive $archive, User $actor, ?Request $request = null): void
    {
        DB::transaction(function () use ($archive, $actor, $request): void {
            $archive->delete();

            $this->activityLog->record(
                user: $actor,
                action: 'archive.trashed',
                description: "Memindahkan arsip \"{$archive->title}\" ke Sampah.",
                subject: $archive,
                metadata: [
                    'uuid' => $archive->uuid,
                    'file_size_bytes' => $archive->file_size_bytes,
                ],
                request: $request,
            );
        });
    }

    /**
     * Restore a soft-deleted archive from Trash back to My Archives without altering quota.
     */
    public function restoreFromTrash(Archive $archive, User $actor, ?Request $request = null): Archive
    {
        return DB::transaction(function () use ($archive, $actor, $request): Archive {
            $archive->restore();

            $this->activityLog->record(
                user: $actor,
                action: 'archive.restored',
                description: "Memulihkan arsip \"{$archive->title}\" dari Sampah.",
                subject: $archive,
                metadata: [
                    'uuid' => $archive->uuid,
                    'file_size_bytes' => $archive->file_size_bytes,
                ],
                request: $request,
            );

            return $archive->fresh(['category', 'subject', 'semester']);
        });
    }

    /**
     * Permanently delete an archive, release quota bytes atomically, and delete physical file strictly after commit.
     */
    public function permanentDelete(Archive $archive, ?User $actor = null, ?Request $request = null): void
    {
        $filePath = $archive->file_path;
        $storageDisk = $archive->storage_disk ?: FileStorageService::PRIVATE_DISK;
        $fileSize = (int) $archive->file_size_bytes;
        $archiveUuid = $archive->uuid;
        $archiveTitle = $archive->title;
        $ownerId = (int) $archive->user_id;

        DB::transaction(function () use ($archive, $actor, $request, $fileSize, $archiveUuid, $archiveTitle, $ownerId): void {
            $owner = User::findOrFail($ownerId);
            $quota = $this->quotaService->lockQuotaForUser($owner);

            $archive->forceDelete();
            $this->quotaService->release($quota, $fileSize);

            $description = $actor !== null
                ? "Menghapus permanen arsip \"{$archiveTitle}\"."
                : "Sistem menghapus permanen arsip \"{$archiveTitle}\" yang melewati masa retensi Sampah.";

            $this->activityLog->record(
                user: $actor,
                action: 'archive.permanently_deleted',
                description: $description,
                subject: $archive,
                metadata: [
                    'uuid' => $archiveUuid,
                    'owner_id' => $ownerId,
                    'file_size_bytes' => $fileSize,
                    'automated' => $actor === null,
                ],
                request: $request,
            );
        });

        $this->fileStorage->delete($filePath, $storageDisk);
    }

    /**
     * Permanently delete all trashed archives owned by the user except those locked under moderation review.
     */
    public function emptyTrash(User $user, ?Request $request = null): int
    {
        $archives = Archive::onlyTrashed()
            ->where('user_id', $user->id)
            ->where('moderation_status', '!=', ModerationStatus::UnderReview->value)
            ->orderBy('id')
            ->get();

        $deletedCount = 0;

        foreach ($archives as $archive) {
            $this->permanentDelete($archive, $user, $request);
            $deletedCount++;
        }

        return $deletedCount;
    }

    /**
     * Increment download counter and return secure force-download response.
     */
    public function download(Archive $archive): StreamedResponse
    {
        $disk = $archive->storage_disk ?: FileStorageService::PRIVATE_DISK;

        $response = $this->fileStorage->download(
            path: $archive->file_path,
            originalFilename: $archive->original_filename,
            disk: $disk,
        );

        $archive->increment('download_count');

        return $response;
    }

    /**
     * Ensure mutual exclusivity between master subject_id and manual custom_subject_name.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: ?int, 1: ?string}
     */
    private function resolveSubjectFields(array $data): array
    {
        if (filled($data['subject_id'] ?? null)) {
            return [(int) $data['subject_id'], null];
        }

        $custom = trim((string) ($data['custom_subject_name'] ?? ''));

        return [null, $custom !== '' ? $custom : null];
    }
}
