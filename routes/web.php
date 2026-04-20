<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MonitoringController;
use App\Http\Controllers\Admin\PresentationSetupController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Panelist\AuthController as PanelistAuthController;
use App\Http\Controllers\Panelist\DashboardController as PanelistDashboardController;
use App\Http\Controllers\Student\StudentPortalController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Panelist\RoomActionController;
use App\Http\Controllers\Panelist\EvaluationController;

Route::get('/', [StudentPortalController::class, 'welcome'])->name('welcome');

Route::get('/dashboard', function () {
    $user = request()->user();

    if ($user && $user->role === 'admin') {
        return redirect()->route('admin.dashboard');
    }

    abort(403, 'Unauthorized access.');
})->middleware(['auth'])->name('dashboard');

Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/presentation-setup', [PresentationSetupController::class, 'index'])
            ->name('presentation-setup.index');

        Route::post('/presentation-setup', [PresentationSetupController::class, 'store'])
            ->name('presentation-setup.store');

        Route::get('/presentation-setup/{presentationSetup}/edit', [PresentationSetupController::class, 'edit'])
            ->name('presentation-setup.edit');

        Route::put('/presentation-setup/{presentationSetup}', [PresentationSetupController::class, 'update'])
            ->name('presentation-setup.update');

        Route::delete('/presentation-setup/{presentationSetup}', [PresentationSetupController::class, 'destroy'])
            ->name('presentation-setup.destroy');

        Route::get('/monitoring', [MonitoringController::class, 'index'])
            ->name('monitoring.index');

        Route::post('/monitoring/rooms/{room}/start', [MonitoringController::class, 'startRoom'])
            ->name('monitoring.rooms.start');

        Route::post('/monitoring/rooms/{room}/finish-day', [MonitoringController::class, 'finishDay'])
            ->name('monitoring.rooms.finish-day');

        Route::post('/monitoring/rooms/{room}/finish', [MonitoringController::class, 'finishRoom'])
            ->name('monitoring.rooms.finish');

        Route::post('/monitoring/groups/{group}/start-presentation', [MonitoringController::class, 'startPresentation'])
            ->name('monitoring.live.start-presentation');

        Route::post('/monitoring/groups/{group}/mark-no-show', [MonitoringController::class, 'markNoShow'])
            ->name('monitoring.live.mark-no-show');

        Route::post('/monitoring/groups/{group}/mark-delayed', [MonitoringController::class, 'markDelayed'])
            ->name('monitoring.live.mark-delayed');

        Route::post('/monitoring/groups/{group}/complete-presentation', [MonitoringController::class, 'completePresentation'])
            ->name('monitoring.live.complete-presentation');

        Route::post('/monitoring/groups/{group}/resume-presentation', [MonitoringController::class, 'resumePresentation'])
            ->name('monitoring.live.resume-presentation');

        Route::get('/reports', [ReportController::class, 'index'])
            ->name('reports.index');
    });

Route::prefix('panelist')->name('panelist.')->group(function () {
    Route::get('/login', [PanelistAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [PanelistAuthController::class, 'login'])->name('login.submit');
    Route::post('/logout', [PanelistAuthController::class, 'logout'])->name('logout');

    Route::middleware('panelist.auth')->group(function () {
        Route::get('/dashboard', [PanelistDashboardController::class, 'index'])->name('dashboard');

        Route::post('/room/start', [RoomActionController::class, 'startRoom'])->name('room.start');
        Route::post('/room/finish-day', [RoomActionController::class, 'finishDay'])->name('room.finish_day');
        Route::post('/room/finish', [RoomActionController::class, 'finishRoom'])->name('room.finish');

        Route::post('/presentation/start', [RoomActionController::class, 'startPresentation'])->name('presentation.start');
        Route::post('/presentation/delay', [RoomActionController::class, 'markDelayed'])->name('presentation.delay');
        Route::post('/presentation/resume', [RoomActionController::class, 'resumePresentation'])->name('presentation.resume');
        Route::post('/presentation/no-show', [RoomActionController::class, 'markNoShow'])->name('presentation.no_show');
        Route::post('/presentation/complete', [RoomActionController::class, 'completePresentation'])->name('presentation.complete');
        Route::post('/evaluation/save', [EvaluationController::class, 'storeOrUpdate'])->name('evaluation.save');
    });
});

Route::prefix('student')->name('student.')->group(function () {
    Route::get('/', [StudentPortalController::class, 'index'])->name('index');

    Route::get('/categories/{presentationSetup}', [StudentPortalController::class, 'showCategoryForm'])
        ->name('category.form');

    Route::post('/categories/{presentationSetup}/register', [StudentPortalController::class, 'register'])
        ->name('register');

    Route::get('/categories/{presentationSetup}/schedule', [StudentPortalController::class, 'showSchedule'])
        ->name('category.schedule');
});

require __DIR__ . '/auth.php';