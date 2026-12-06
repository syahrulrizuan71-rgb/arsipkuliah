<?php

namespace App\Services;

use App\Enums\ArchiveVisibility;
use App\Enums\ModerationStatus;
use App\Enums\UserStatus;
use App\Models\Archive;
use App\Models\Favorite;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class FavoriteService
{
    /**
     * Toggle favorite state for a user & archive.
     *
     * @return bool True if favorited, false if removed from favorites.
     */
    public function toggle(User $user, Archive $archive): bool
    {
        return DB::transaction(function () use ($user, $archive): bool {
            $existing = Favorite::where('user_id', $user->id)
                ->where('archive_id', $archive->id)
                ->first();

            if ($existing !== null) {
                $existing->delete();

                return false;
            }

            Favorite::create([
                'user_id' => $user->id,
                'archive_id' => $archive->id,
                'created_at' => now(),
            ]);

            return true;
        });
    }

    /**
     * Query archives favorited by the user that are currently still accessible to them.
     * Automatically hides other users' archives if switched to private, trashed, unpublished, or owner inactive.
     *
     * @return Builder<Archive>
     */
    public function queryVisibleFavorites(User $user): Builder
    {
        return Archive::query()
            ->select('archives.*')
            ->join('favorites', function ($join) use ($user): void {
                $join->on('favorites.archive_id', '=', 'archives.id')
                    ->where('favorites.user_id', '=', $user->id);
            })
            ->whereNull('archives.deleted_at')
            ->where(function (Builder $query) use ($user): void {
                $query->where('archives.user_id', $user->id)
                    ->orWhere(function (Builder $publicQuery): void {
                        $publicQuery->where('archives.visibility', ArchiveVisibility::Public->value)
                            ->where('archives.moderation_status', '!=', ModerationStatus::Unpublished->value)
                            ->whereHas('user', function (Builder $ownerQuery): void {
                                $ownerQuery->where('status', UserStatus::Active->value);
                            });
                    });
            })
            ->orderByDesc('favorites.created_at');
    }
}
