<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

class ProfileService
{
    public function __construct(
        private readonly FileStorageService $fileStorage,
        private readonly ActivityLogService $activityLog,
    ) {}

    /**
     * Update student's full name and optional profile avatar in private storage.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateProfile(
        User $user,
        array $data,
        ?UploadedFile $avatarFile = null,
        ?Request $request = null,
    ): User {
        $oldAvatarPath = $user->avatar_path;
        $newAvatarPath = null;

        if ($avatarFile !== null) {
            $stored = $this->fileStorage->store($avatarFile, "avatars/{$user->id}");
            $newAvatarPath = $stored['file_path'];
        }

        try {
            $updatedUser = DB::transaction(function () use ($user, $data, $newAvatarPath, $request): User {
                $user->update([
                    'name' => $data['name'],
                    'avatar_path' => $newAvatarPath ?? $user->avatar_path,
                ]);

                if (array_key_exists('gender', $data) && $data['gender'] !== null && $user->studentProfile) {
                    $user->studentProfile->update([
                        'gender' => $data['gender'],
                    ]);
                }

                $this->activityLog->record(
                    user: $user,
                    action: 'profile.updated',
                    description: 'Memperbarui data profil akun.',
                    subject: $user,
                    metadata: [
                        'avatar_updated' => $newAvatarPath !== null,
                    ],
                    request: $request,
                );

                return $user->fresh(['studentProfile', 'storageQuota']);
            });
        } catch (Throwable $exception) {
            if ($newAvatarPath !== null) {
                $this->fileStorage->delete($newAvatarPath);
            }

            throw $exception;
        }

        if ($newAvatarPath !== null && $oldAvatarPath !== $newAvatarPath) {
            $this->fileStorage->delete($oldAvatarPath);
        }

        return $updatedUser;
    }

    /**
     * Update user password and record an activity log.
     */
    public function updatePassword(User $user, string $newPassword, ?Request $request = null): void
    {
        DB::transaction(function () use ($user, $newPassword, $request): void {
            $user->update([
                'password' => $newPassword,
            ]);

            $this->activityLog->record(
                user: $user,
                action: 'profile.password_updated',
                description: 'Mengubah password akun.',
                subject: $user,
                request: $request,
            );
        });
    }
}
