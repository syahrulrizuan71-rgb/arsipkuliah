<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class StudentProfile extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'nim',
        'gender',
        'study_program',
        'cohort_year',
        'ktm_path',
        'verification_note',
        'verified_by',
        'verified_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cohort_year' => 'integer',
            'verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Distinct study programs belonging to active verified students.
     *
     * @return Collection<int, string>
     */
    public static function activeStudyPrograms(): Collection
    {
        return self::query()
            ->whereNotNull('study_program')
            ->where('study_program', '!=', '')
            ->whereHas('user', function ($q): void {
                $q->where('role', UserRole::Student->value)
                    ->where('status', UserStatus::Active->value);
            })
            ->select('study_program')
            ->distinct()
            ->orderBy('study_program')
            ->pluck('study_program');
    }
}
