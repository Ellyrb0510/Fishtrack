<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminDataController;
use App\Http\Controllers\AdminMonitoringController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LandingPageController;
use App\Http\Controllers\MonitoringSessionController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProcessingJobController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\VideoController;
use App\Http\Middleware\EnsureActiveAccount;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingPageController::class)->name('landing');
Route::view('/privacy', 'privacy')->name('privacy');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:register')
        ->name('register.store');
});

Route::middleware(['auth', EnsureActiveAccount::class, 'auth.session'])->group(function (): void {
    Route::prefix('admin')->name('admin.')->middleware('can:administer')->group(function (): void {
        Route::get('/', AdminDashboardController::class)->name('dashboard');
        Route::get('/data', [AdminDataController::class, 'index'])->name('data.index');
        Route::get('/data/videos/{video}', [AdminDataController::class, 'show'])->name('data.show');
        Route::get('/data/videos/{video}/download', [AdminDataController::class, 'downloadOriginal'])->name('data.download');
        Route::put('/model-settings/confidence-threshold', [SettingsController::class, 'updateModelConfidenceThreshold'])
            ->name('model-settings.confidence-threshold.update');
        Route::resource('users', AdminUserController::class)->only(['index', 'create', 'store', 'edit', 'update']);
        Route::get('/monitoring', AdminMonitoringController::class)->name('monitoring.index');
        Route::get('/monitoring/{monitoringSession}', [MonitoringSessionController::class, 'show'])->name('monitoring.show');
        Route::patch('/monitoring/{monitoringSession}', [MonitoringSessionController::class, 'update'])->name('monitoring.update');
        Route::get('/monitoring/{monitoringSession}/report', [ReportController::class, 'show'])->name('monitoring.report');
        Route::get('/archived-sessions/{archivedMonitoringSession}', [MonitoringSessionController::class, 'showArchived'])->name('monitoring.archived.show');
        Route::get('/archived-sessions/{archivedMonitoringSession}/report', [ReportController::class, 'showArchived'])->name('monitoring.archived.report');
        Route::get('/archived-sessions/{archivedMonitoringSession}/csv', [ReportController::class, 'exportCsvArchived'])->name('monitoring.archived.csv');
    });

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/videos', [VideoController::class, 'index'])->name('videos.index');
    Route::post('/videos', [VideoController::class, 'store'])
        ->middleware('throttle:video-upload')
        ->name('videos.store');
    Route::get('/videos/{video}/preview', [VideoController::class, 'preview'])->name('videos.preview');
    Route::post('/videos/{video}/preview', [VideoController::class, 'preparePreview'])->name('videos.prepare-preview');
    Route::delete('/videos/{video}', [VideoController::class, 'destroy'])->name('videos.destroy');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/{monitoringSession}', [ReportController::class, 'show'])->name('reports.show');
    Route::get('/reports/{monitoringSession}/csv', [ReportController::class, 'exportCsv'])->name('reports.csv');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::delete('/notifications', [NotificationController::class, 'destroy'])->name('notifications.destroy');

    Route::get('/monitoring-sessions', [MonitoringSessionController::class, 'index'])->name('monitoring-sessions.index');
    Route::post('/monitoring-sessions', [MonitoringSessionController::class, 'store'])->name('monitoring-sessions.store');
    Route::get('/monitoring-sessions/{monitoringSession}', [MonitoringSessionController::class, 'show'])->name('monitoring-sessions.show');
    Route::post('/monitoring-sessions/{monitoringSession}/processing-jobs', [ProcessingJobController::class, 'store'])
        ->middleware('throttle:video-processing')
        ->name('monitoring-sessions.processing-jobs.store');
    Route::patch('/monitoring-sessions/{monitoringSession}', [MonitoringSessionController::class, 'update'])->name('monitoring-sessions.update');
    Route::delete('/monitoring-sessions/{monitoringSession}', [MonitoringSessionController::class, 'destroy'])->name('monitoring-sessions.destroy');
    Route::get('/processing-jobs/{processingJob}/live', [ProcessingJobController::class, 'show'])->name('processing-jobs.live');
    Route::get('/processing-jobs/{processingJob}/status', [ProcessingJobController::class, 'status'])->name('processing-jobs.status');
    Route::post('/processing-jobs/{processingJob}/cancel', [ProcessingJobController::class, 'cancel'])->name('processing-jobs.cancel');
    Route::get('/processing-jobs/{processingJob}/preview', [ProcessingJobController::class, 'preview'])->name('processing-jobs.preview');
    Route::get('/processing-jobs/{processingJob}/annotated-video', [MonitoringSessionController::class, 'annotatedVideo'])->name('processing-jobs.annotated-video');

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
