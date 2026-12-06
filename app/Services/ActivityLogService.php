<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ActivityLogService
{
    /**
     * Record an audit or user activity log entry.
     *
     * @param  array<string, mixed>|null  $metadata
     */
    public function record(
        ?User $user,
        string $action,
        string $description,
        ?Model $subject = null,
        ?array $metadata = null,
        ?Request $request = null,
    ): ActivityLog {
        $httpRequest = $request ?? (app()->bound('request') ? request() : null);

        $userAgent = $httpRequest?->userAgent();

        return ActivityLog::create([
            'user_id' => $user?->id,
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'description' => Str::limit($description, 255, ''),
            'metadata' => $metadata,
            'ip_address' => $httpRequest?->ip(),
            'user_agent' => $userAgent !== null ? Str::limit($userAgent, 255, '') : null,
            'created_at' => now(),
        ]);
    }
}
