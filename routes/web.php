<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\MasterDataController;
use App\Http\Controllers\Admin\NotificationSummaryController as AdminNotificationSummaryController;
use App\Http\Controllers\Admin\PublicArchiveController as AdminPublicArchiveController;
use App\Http\Controllers\Admin\ReportModerationController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StudentManagementController;
use App\Http\Controllers\Admin\StudentVerificationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\VerificationNoticeController;
use App\Http\Controllers\Student\ArchiveController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\FavoriteController;
use App\Http\Controllers\Student\NotificationSummaryController as StudentNotificationSummaryController;
use App\Http\Controllers\Student\ProfileController;
use App\Http\Controllers\Student\PublicCatalogController;
use App\Http\Controllers\Student\ReportController;
use App\Http\Controllers\Student\StorageController;
use App\Http\Controllers\Student\TrashController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');
Route::view('/offline', 'offline')->name('offline');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', LogoutController::class)->name('logout');

    Route::get('/verification-notice', [VerificationNoticeController::class, 'show'])
        ->name('verification.notice');
    Route::post('/verification-notice/resubmit', [VerificationNoticeController::class, 'resubmit'])
        ->name('verification.resubmit');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/profile/avatar', [ProfileController::class, 'avatar'])
        ->name('student.profile.avatar');

    Route::get('/archives/{archive}', [ArchiveController::class, 'show'])
        ->whereUuid('archive')
        ->name('student.archives.show');

    Route::get('/archives/{archive}/preview', [ArchiveController::class, 'preview'])
        ->whereUuid('archive')
        ->name('student.archives.preview');

    Route::get('/archives/{archive}/download', [ArchiveController::class, 'download'])
        ->whereUuid('archive')
        ->name('student.archives.download');
});

Route::middleware(['auth', 'role:student', 'active'])->group(function (): void {
    Route::get('/dashboard', StudentDashboardController::class)
        ->name('student.dashboard');

    Route::get('/archives', [ArchiveController::class, 'index'])
        ->name('student.archives.index');
    Route::post('/archives', [ArchiveController::class, 'store'])
        ->middleware('throttle:archive-upload')
        ->name('student.archives.store');
    Route::get('/archives/{archive}/edit', [ArchiveController::class, 'edit'])
        ->whereUuid('archive')
        ->name('student.archives.edit');
    Route::put('/archives/{archive}', [ArchiveController::class, 'update'])
        ->whereUuid('archive')
        ->name('student.archives.update');
    Route::put('/archives/{archive}/file', [ArchiveController::class, 'replaceFile'])
        ->whereUuid('archive')
        ->middleware('throttle:archive-upload')
        ->name('student.archives.replace-file');
    Route::delete('/archives/{archive}', [ArchiveController::class, 'destroy'])
        ->whereUuid('archive')
        ->name('student.archives.destroy');

    Route::get('/public-archives', [PublicCatalogController::class, 'index'])
        ->name('student.public-archives.index');

    Route::get('/favorites', [FavoriteController::class, 'index'])
        ->name('student.favorites.index');

    Route::post('/archives/{archive}/favorite', [FavoriteController::class, 'toggle'])
        ->whereUuid('archive')
        ->name('student.archives.favorite.toggle');

    Route::post('/archives/{archive}/report', [ReportController::class, 'store'])
        ->whereUuid('archive')
        ->middleware('throttle:archive-report')
        ->name('student.archives.report');

    Route::get('/trash', [TrashController::class, 'index'])
        ->name('student.trash.index');
    Route::delete('/trash', [TrashController::class, 'empty'])
        ->name('student.trash.empty');
    Route::post('/trash/{archive}/restore', [TrashController::class, 'restore'])
        ->withTrashed()
        ->whereUuid('archive')
        ->name('student.trash.restore');
    Route::delete('/trash/{archive}', [TrashController::class, 'forceDelete'])
        ->withTrashed()
        ->whereUuid('archive')
        ->name('student.trash.force-delete');

    Route::get('/storage', StorageController::class)
        ->name('student.storage.index');

    Route::get('/notifications/summary', StudentNotificationSummaryController::class)
        ->name('student.notifications.summary');

    Route::get('/settings', [ProfileController::class, 'edit'])
        ->name('student.settings');
    Route::put('/settings/profile', [ProfileController::class, 'update'])
        ->name('student.settings.profile');
    Route::put('/settings/password', [ProfileController::class, 'updatePassword'])
        ->name('student.settings.password');
});

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin', 'active'])
    ->group(function (): void {
        Route::get('/dashboard', AdminDashboardController::class)
            ->name('dashboard');
        Route::get('/notifications/summary', AdminNotificationSummaryController::class)
            ->name('notifications.summary');

        Route::get('/verifications', [StudentVerificationController::class, 'index'])
            ->name('verifications.index');
        Route::get('/verifications/{studentProfile}', [StudentVerificationController::class, 'show'])
            ->name('verifications.show');
        Route::post('/verifications/{studentProfile}/approve', [StudentVerificationController::class, 'approve'])
            ->name('verifications.approve');
        Route::post('/verifications/{studentProfile}/reject', [StudentVerificationController::class, 'reject'])
            ->name('verifications.reject');

        Route::get('/students/{studentProfile}/ktm', [StudentVerificationController::class, 'showKtm'])
            ->name('students.ktm');

        Route::get('/students', [StudentManagementController::class, 'index'])
            ->name('students.index');
        Route::get('/students/{user}', [StudentManagementController::class, 'show'])
            ->whereNumber('user')
            ->name('students.show');
        Route::patch('/students/{user}/status', [StudentManagementController::class, 'updateStatus'])
            ->whereNumber('user')
            ->name('students.status');
        Route::patch('/students/{user}/quota', [StudentManagementController::class, 'updateQuota'])
            ->whereNumber('user')
            ->name('students.quota');
        Route::post('/students/{user}/reset-password', [StudentManagementController::class, 'resetPassword'])
            ->whereNumber('user')
            ->name('students.reset-password');

        Route::prefix('master-data')->name('master-data.')->group(function (): void {
            Route::get('/', [MasterDataController::class, 'index'])->name('index');

            Route::post('/categories', [MasterDataController::class, 'storeCategory'])->name('categories.store');
            Route::put('/categories/{category}', [MasterDataController::class, 'updateCategory'])->name('categories.update');
            Route::patch('/categories/{category}/toggle', [MasterDataController::class, 'toggleCategory'])->name('categories.toggle');
            Route::delete('/categories/{category}', [MasterDataController::class, 'destroyCategory'])->name('categories.destroy');

            Route::post('/subjects', [MasterDataController::class, 'storeSubject'])->name('subjects.store');
            Route::put('/subjects/{subject}', [MasterDataController::class, 'updateSubject'])->name('subjects.update');
            Route::patch('/subjects/{subject}/toggle', [MasterDataController::class, 'toggleSubject'])->name('subjects.toggle');
            Route::delete('/subjects/{subject}', [MasterDataController::class, 'destroySubject'])->name('subjects.destroy');

            Route::post('/semesters', [MasterDataController::class, 'storeSemester'])->name('semesters.store');
            Route::put('/semesters/{semester}', [MasterDataController::class, 'updateSemester'])->name('semesters.update');
            Route::patch('/semesters/{semester}/toggle', [MasterDataController::class, 'toggleSemester'])->name('semesters.toggle');
            Route::delete('/semesters/{semester}', [MasterDataController::class, 'destroySemester'])->name('semesters.destroy');
        });

        Route::get('/public-archives', [AdminPublicArchiveController::class, 'index'])
            ->name('public-archives.index');

        Route::get('/reports', [ReportModerationController::class, 'index'])
            ->name('reports.index');
        Route::get('/reports/{report}', [ReportModerationController::class, 'show'])
            ->whereNumber('report')
            ->name('reports.show');
        Route::post('/reports/{report}/moderate', [ReportModerationController::class, 'moderate'])
            ->whereNumber('report')
            ->name('reports.moderate');

        Route::get('/audit-logs', [AuditLogController::class, 'index'])
            ->name('audit-logs.index');

        Route::get('/settings', [SettingController::class, 'index'])
            ->name('settings.index');
        Route::put('/settings', [SettingController::class, 'update'])
            ->name('settings.update');
    });
