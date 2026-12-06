<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\StorageQuota;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminStudentService
{
    public function __construct(
        private readonly StorageQuotaService $quotaService,
        private readonly ActivityLogService $activityLog,
    ) {}

    /**
     * Toggle a verified student's account status between active and inactive.
     */
    public function toggleStatus(User $student, UserStatus $newStatus, User $admin, ?Request $request = null): User
    {
        if ($student->role !== UserRole::Student) {
            abort(404, 'Akun mahasiswa tidak ditemukan.');
        }

        if (! in_array($newStatus, [UserStatus::Active, UserStatus::Inactive], true)) {
            abort(422, 'Status target hanya dapat berupa aktif atau nonaktif.');
        }

        if (! in_array($student->status, [UserStatus::Active, UserStatus::Inactive], true)) {
            abort(422, 'Hanya akun mahasiswa yang sudah diverifikasi yang dapat diaktifkan atau dinonaktifkan di halaman ini.');
        }

        return DB::transaction(function () use ($student, $newStatus, $admin, $request): User {
            $oldStatus = $student->status;

            $student->update([
                'status' => $newStatus,
            ]);

            if ($newStatus === UserStatus::Active) {
                $this->quotaService->lockQuotaForUser($student);
            }

            $nim = $student->studentProfile?->nim;
            $labelAction = $newStatus === UserStatus::Active ? 'mengaktifkan' : 'menonaktifkan';

            $this->activityLog->record(
                user: $admin,
                action: 'user.status_changed',
                description: "Administrator {$labelAction} akun mahasiswa {$student->name}".($nim ? " (NIM {$nim})" : '').'.',
                subject: $student,
                metadata: [
                    'student_user_id' => $student->id,
                    'nim' => $nim,
                    'from' => $oldStatus->value,
                    'to' => $newStatus->value,
                ],
                request: $request,
            );

            return $student->fresh(['studentProfile', 'storageQuota']);
        });
    }

    /**
     * Update a student's storage quota limit without ever deleting existing archives.
     */
    public function updateQuota(User $student, int $newQuotaBytes, User $admin, ?Request $request = null): StorageQuota
    {
        if ($student->role !== UserRole::Student) {
            abort(404, 'Akun mahasiswa tidak ditemukan.');
        }

        if ($newQuotaBytes <= 0) {
            abort(422, 'Batas kuota harus lebih besar dari 0.');
        }

        return DB::transaction(function () use ($student, $newQuotaBytes, $admin, $request): StorageQuota {
            $quota = $this->quotaService->lockQuotaForUser($student);
            $oldQuotaBytes = (int) $quota->quota_bytes;

            $quota->quota_bytes = $newQuotaBytes;
            $quota->save();

            $nim = $student->studentProfile?->nim;

            $this->activityLog->record(
                user: $admin,
                action: 'quota.updated',
                description: "Administrator memperbarui batas kuota mahasiswa {$student->name}".($nim ? " (NIM {$nim})" : '').'.',
                subject: $quota,
                metadata: [
                    'student_user_id' => $student->id,
                    'nim' => $nim,
                    'old_quota_bytes' => $oldQuotaBytes,
                    'new_quota_bytes' => $newQuotaBytes,
                    'used_bytes' => $quota->used_bytes,
                ],
                request: $request,
            );

            return $quota->fresh();
        });
    }

    /**
     * Generate and assign a one-time readable temporary password for a student account.
     */
    public function resetPassword(User $student, User $admin, ?Request $request = null): string
    {
        if ($student->role !== UserRole::Student) {
            abort(404, 'Akun mahasiswa tidak ditemukan.');
        }

        $temporaryPassword = $this->generateTemporaryPassword();

        return DB::transaction(function () use ($student, $admin, $temporaryPassword, $request): string {
            $student->update([
                'password' => $temporaryPassword,
            ]);

            $nim = $student->studentProfile?->nim;

            $this->activityLog->record(
                user: $admin,
                action: 'user.password_reset',
                description: "Administrator mereset kata sandi sementara mahasiswa {$student->name}".($nim ? " (NIM {$nim})" : '').'.',
                subject: $student,
                metadata: [
                    'student_user_id' => $student->id,
                    'nim' => $nim,
                ],
                request: $request,
            );

            return $temporaryPassword;
        });
    }

    private function generateTemporaryPassword(int $length = 10): string
    {
        $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $lower = 'abcdefghjkmnpqrstuvwxyz';
        $digits = '23456789';
        $all = $upper.$lower.$digits;

        $chars = [
            $upper[random_int(0, strlen($upper) - 1)],
            $lower[random_int(0, strlen($lower) - 1)],
            $digits[random_int(0, strlen($digits) - 1)],
        ];

        for ($i = count($chars); $i < $length; $i++) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }

        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }
}
