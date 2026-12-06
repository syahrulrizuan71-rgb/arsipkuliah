<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\StorageQuota;
use App\Models\StudentProfile;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

class VerificationService
{
    public const DEFAULT_QUOTA_BYTES = 524288000;

    public function __construct(
        private readonly FileStorageService $fileStorage,
        private readonly ActivityLogService $activityLog,
    ) {}

    /**
     * Register a new student account with KTM photo stored in private storage.
     *
     * @param  array<string, mixed>  $data
     */
    public function registerStudent(array $data, UploadedFile $ktmFile, ?Request $request = null): User
    {
        $storedPath = null;

        try {
            return DB::transaction(function () use ($data, $ktmFile, $request, &$storedPath): User {
                $user = User::create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => $data['password'],
                    'role' => UserRole::Student,
                    'status' => UserStatus::Pending,
                ]);

                $stored = $this->fileStorage->store($ktmFile, "ktm/{$user->id}");
                $storedPath = $stored['file_path'];

                $profile = StudentProfile::create([
                    'user_id' => $user->id,
                    'nim' => $data['nim'],
                    'gender' => $data['gender'] ?? null,
                    'study_program' => $data['study_program'],
                    'cohort_year' => (int) $data['cohort_year'],
                    'ktm_path' => $storedPath,
                ]);

                $this->activityLog->record(
                    user: $user,
                    action: 'user.registered',
                    description: "Mahasiswa {$user->name} (NIM {$profile->nim}) mendaftar dan menunggu verifikasi.",
                    subject: $profile,
                    metadata: [
                        'nim' => $profile->nim,
                        'study_program' => $profile->study_program,
                        'cohort_year' => $profile->cohort_year,
                    ],
                    request: $request,
                );

                return $user->load('studentProfile');
            });
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                $this->fileStorage->delete($storedPath);
            }

            throw $exception;
        }
    }

    /**
     * Allow a rejected student to resubmit academic details and/or a new KTM photo.
     *
     * @param  array<string, mixed>  $data
     */
    public function resubmitVerification(
        User $user,
        array $data,
        ?UploadedFile $ktmFile = null,
        ?Request $request = null,
    ): StudentProfile {
        if ($user->status !== UserStatus::Rejected) {
            abort(403, 'Pengajuan ulang hanya tersedia untuk akun yang ditolak.');
        }

        $profile = $user->studentProfile()->firstOrFail();
        $oldKtmPath = $profile->ktm_path;
        $newKtmPath = null;

        if ($ktmFile !== null) {
            $stored = $this->fileStorage->store($ktmFile, "ktm/{$user->id}");
            $newKtmPath = $stored['file_path'];
        }

        try {
            $updatedProfile = DB::transaction(function () use ($user, $profile, $data, $newKtmPath, $request): StudentProfile {
                $user->update([
                    'name' => $data['name'],
                    'status' => UserStatus::Pending,
                ]);

                $profile->update([
                    'study_program' => $data['study_program'],
                    'cohort_year' => (int) $data['cohort_year'],
                    'ktm_path' => $newKtmPath ?? $profile->ktm_path,
                    'verification_note' => null,
                    'verified_by' => null,
                    'verified_at' => null,
                ]);

                $this->activityLog->record(
                    user: $user,
                    action: 'user.verification_resubmitted',
                    description: "Mahasiswa {$user->name} (NIM {$profile->nim}) mengirim ulang data verifikasi.",
                    subject: $profile,
                    metadata: [
                        'nim' => $profile->nim,
                        'study_program' => $profile->study_program,
                        'cohort_year' => $profile->cohort_year,
                        'ktm_replaced' => $newKtmPath !== null,
                    ],
                    request: $request,
                );

                return $profile->fresh(['user']);
            });
        } catch (Throwable $exception) {
            if ($newKtmPath !== null) {
                $this->fileStorage->delete($newKtmPath);
            }

            throw $exception;
        }

        if ($newKtmPath !== null && $oldKtmPath !== $newKtmPath) {
            $this->fileStorage->delete($oldKtmPath);
        }

        return $updatedProfile;
    }

    /**
     * Approve a student's registration and initialize their storage quota.
     */
    public function approveStudent(StudentProfile $profile, User $admin, ?Request $request = null): StudentProfile
    {
        return DB::transaction(function () use ($profile, $admin, $request): StudentProfile {
            $student = $profile->user()->firstOrFail();

            $student->update([
                'status' => UserStatus::Active,
            ]);

            $profile->update([
                'verification_note' => null,
                'verified_by' => $admin->id,
                'verified_at' => now(),
            ]);

            $defaultQuotaBytes = $this->resolveDefaultQuotaBytes();

            $quota = StorageQuota::firstOrCreate(
                ['user_id' => $student->id],
                [
                    'quota_bytes' => $defaultQuotaBytes,
                    'used_bytes' => 0,
                ]
            );

            $this->activityLog->record(
                user: $admin,
                action: 'user.verified',
                description: "Administrator menyetujui akun mahasiswa {$student->name} (NIM {$profile->nim}).",
                subject: $profile,
                metadata: [
                    'student_user_id' => $student->id,
                    'nim' => $profile->nim,
                    'quota_bytes' => $quota->quota_bytes,
                ],
                request: $request,
            );

            return $profile->fresh(['user', 'verifier']);
        });
    }

    /**
     * Reject a student's registration with an explanatory reason.
     */
    public function rejectStudent(StudentProfile $profile, User $admin, string $note, ?Request $request = null): StudentProfile
    {
        return DB::transaction(function () use ($profile, $admin, $note, $request): StudentProfile {
            $student = $profile->user()->firstOrFail();

            $student->update([
                'status' => UserStatus::Rejected,
            ]);

            $profile->update([
                'verification_note' => $note,
                'verified_by' => $admin->id,
                'verified_at' => now(),
            ]);

            $this->activityLog->record(
                user: $admin,
                action: 'user.rejected',
                description: "Administrator menolak verifikasi mahasiswa {$student->name} (NIM {$profile->nim}).",
                subject: $profile,
                metadata: [
                    'student_user_id' => $student->id,
                    'nim' => $profile->nim,
                    'verification_note' => $note,
                ],
                request: $request,
            );

            return $profile->fresh(['user', 'verifier']);
        });
    }

    private function resolveDefaultQuotaBytes(): int
    {
        $configured = SystemSetting::where('setting_key', 'default_quota_bytes')->value('setting_value');
        $bytes = is_numeric($configured) ? (int) $configured : 0;

        return $bytes > 0 ? $bytes : self::DEFAULT_QUOTA_BYTES;
    }
}
