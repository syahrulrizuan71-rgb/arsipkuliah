<?php

namespace App\Policies;

use App\Enums\ArchiveVisibility;
use App\Enums\ModerationStatus;
use App\Enums\UserStatus;
use App\Models\Archive;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ArchivePolicy
{
    /**
     * Determine whether the user can view the archive details.
     */
    public function view(User $user, Archive $archive): Response
    {
        if ($user->id === $archive->user_id) {
            return Response::allow();
        }

        if (
            $user->isAdmin()
            && ! $archive->trashed()
            && $archive->moderation_status === ModerationStatus::UnderReview
        ) {
            return Response::allow();
        }

        if ($archive->trashed() || $archive->visibility === ArchiveVisibility::Private) {
            return Response::denyWithStatus(404);
        }

        $archive->loadMissing('user');

        if (
            $archive->moderation_status === ModerationStatus::Unpublished
            || $archive->user?->status !== UserStatus::Active
        ) {
            return Response::denyWithStatus(404);
        }

        return Response::allow();
    }

    /**
     * Determine whether the user can update metadata or replace the file.
     */
    public function update(User $user, Archive $archive): Response
    {
        if ($user->id !== $archive->user_id) {
            return Response::deny('Anda tidak memiliki izin untuk mengubah arsip ini.');
        }

        if ($archive->trashed()) {
            return Response::deny('Arsip di Sampah harus dipulihkan terlebih dahulu sebelum diubah.');
        }

        if ($archive->moderation_status === ModerationStatus::UnderReview) {
            return Response::deny('Arsip sedang ditinjau oleh Administrator dan sementara tidak dapat diubah.');
        }

        return Response::allow();
    }

    /**
     * Determine whether the user can soft-delete (move to Trash) the archive.
     */
    public function delete(User $user, Archive $archive): Response
    {
        if ($user->id !== $archive->user_id) {
            return Response::deny('Anda tidak memiliki izin untuk menghapus arsip ini.');
        }

        if ($archive->trashed()) {
            return Response::deny('Arsip sudah berada di Sampah.');
        }

        if ($archive->moderation_status === ModerationStatus::UnderReview) {
            return Response::deny('Arsip sedang ditinjau oleh Administrator dan sementara tidak dapat dihapus.');
        }

        return Response::allow();
    }

    /**
     * Determine whether the user can download the physical file.
     */
    public function download(User $user, Archive $archive): Response
    {
        if ($user->id === $archive->user_id) {
            return Response::allow();
        }

        if (
            $user->isAdmin()
            && ! $archive->trashed()
            && $archive->moderation_status === ModerationStatus::UnderReview
        ) {
            return Response::allow();
        }

        $viewResponse = $this->view($user, $archive);

        if ($viewResponse->denied()) {
            return $viewResponse;
        }

        if (! $archive->allow_download) {
            return Response::deny('Pemilik arsip tidak mengizinkan pengunduhan untuk arsip ini.');
        }

        return Response::allow();
    }

    /**
     * Determine whether the user can restore a trashed archive (Phase 4).
     */
    public function restore(User $user, Archive $archive): Response
    {
        if ($user->id !== $archive->user_id || ! $archive->trashed()) {
            return Response::deny('Anda tidak memiliki izin untuk memulihkan arsip ini.');
        }

        return Response::allow();
    }

    /**
     * Determine whether the user can permanently delete an archive (Phase 4).
     */
    public function forceDelete(User $user, Archive $archive): Response
    {
        if ($user->id !== $archive->user_id) {
            return Response::deny('Anda tidak memiliki izin untuk menghapus permanen arsip ini.');
        }

        if ($archive->moderation_status === ModerationStatus::UnderReview) {
            return Response::deny('Arsip sedang ditinjau oleh Administrator dan tidak dapat dihapus permanen.');
        }

        return Response::allow();
    }

    /**
     * Determine whether the user can favorite/unfavorite an archive.
     */
    public function favorite(User $user, Archive $archive): Response
    {
        if (! $user->isStudent()) {
            return Response::deny('Hanya mahasiswa yang dapat menandai arsip favorit.');
        }

        if ($archive->trashed()) {
            return Response::deny('Arsip di Sampah tidak dapat ditandai sebagai favorit.');
        }

        return $this->view($user, $archive);
    }

    /**
     * Determine whether a student can report a public archive owned by another active student.
     */
    public function report(User $user, Archive $archive): Response
    {
        if (! $user->isStudent() || ! $user->isActive()) {
            return Response::deny('Hanya mahasiswa aktif yang dapat melaporkan arsip publik.');
        }

        if ($user->id === $archive->user_id) {
            return Response::deny('Anda tidak dapat melaporkan arsip milik sendiri.');
        }

        if ($archive->trashed() || $archive->visibility !== ArchiveVisibility::Public) {
            return Response::denyWithStatus(404);
        }

        $archive->loadMissing('user');

        if (
            $archive->moderation_status === ModerationStatus::Unpublished
            || $archive->user?->status !== UserStatus::Active
        ) {
            return Response::denyWithStatus(404);
        }

        return Response::allow();
    }
}
