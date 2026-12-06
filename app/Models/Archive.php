<?php

namespace App\Models;

use App\Enums\ArchiveVisibility;
use App\Enums\ModerationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Archive extends Model
{
    /**
     * Supported sort options across Student and Admin archive catalogs.
     *
     * @var list<string>
     */
    public const ALLOWED_SORTS = [
        'latest',
        'oldest',
        'most_downloaded',
        'title_asc',
        'title_desc',
        'size_desc',
    ];

    use SoftDeletes;

    public static function normalizeSort(?string $sort): string
    {
        $value = (string) $sort;

        return in_array($value, self::ALLOWED_SORTS, true) ? $value : 'latest';
    }

    public function scopeApplySort(Builder $query, string $sort): Builder
    {
        return match ($sort) {
            'oldest' => $query->oldest(),
            'most_downloaded' => $query->orderByDesc('download_count')->latest(),
            'title_asc' => $query->orderBy('title', 'asc'),
            'title_desc' => $query->orderBy('title', 'desc'),
            'size_desc' => $query->orderBy('file_size_bytes', 'desc'),
            default => $query->latest(),
        };
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'uuid',
        'user_id',
        'category_id',
        'subject_id',
        'custom_subject_name',
        'semester_id',
        'academic_year',
        'title',
        'description',
        'visibility',
        'allow_download',
        'moderation_status',
        'moderation_note',
        'original_filename',
        'stored_filename',
        'storage_disk',
        'file_path',
        'mime_type',
        'extension',
        'file_size_bytes',
        'download_count',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'visibility' => ArchiveVisibility::class,
            'allow_download' => 'boolean',
            'moderation_status' => ModerationStatus::class,
            'file_size_bytes' => 'integer',
            'download_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Archive $archive): void {
            if (blank($archive->uuid)) {
                $archive->uuid = (string) Str::uuid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function favoritedByUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')
            ->withPivot(['id', 'created_at']);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }
}
