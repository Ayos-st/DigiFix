<?php

use App\Http\Controllers\Admin\AnalyticsController as AdminAnalyticsController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CategoryLocationController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DivisionController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\TicketController as AdminTicketController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Technician\DashboardController as TechnicianDashboardController;
use App\Http\Controllers\Technician\TicketController as TechnicianTicketController;
use App\Http\Controllers\Technician\WorkLogController as TechnicianWorkLogController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'role:pelapor'])->group(function () {
    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::get('/verifications', [VerificationController::class, 'index'])->name('verifications.index');
    Route::post('/tickets/{ticket}/verify', [VerificationController::class, 'verify'])->name('tickets.verify');
    Route::get('/feedback', [FeedbackController::class, 'index'])->name('feedback.index');
    Route::post('/tickets/{ticket}/feedback', [FeedbackController::class, 'store'])->name('tickets.feedback.store');
});

Route::middleware(['auth', 'role:teknisi'])
    ->prefix('technician')
    ->name('technician.')
    ->group(function () {
        Route::get('/dashboard', [TechnicianDashboardController::class, 'index'])->name('dashboard');
        Route::get('/tickets', [TechnicianTicketController::class, 'index'])->name('tickets.index');
        Route::get('/history', [TechnicianTicketController::class, 'history'])->name('history');
        Route::post('/tickets/{ticket}/take', [TechnicianTicketController::class, 'take'])->name('tickets.take');
        Route::post('/tickets/{ticket}/work-logs', [TechnicianWorkLogController::class, 'store'])->name('tickets.work-logs.store');
        Route::post('/tickets/{ticket}/request-verification', [TechnicianWorkLogController::class, 'requestVerification'])->name('tickets.request-verification');
    });

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::get('/tickets', [AdminTicketController::class, 'index'])->name('tickets.index');
        Route::get('/tickets/{ticket}', [AdminTicketController::class, 'show'])->name('tickets.show');
        Route::patch('/tickets/{ticket}/priority', [AdminTicketController::class, 'updatePriority'])->name('tickets.priority.update');
        Route::post('/tickets/{ticket}/assign', [AdminTicketController::class, 'assign'])->name('tickets.assign');
        Route::post('/tickets/{ticket}/reject', [AdminTicketController::class, 'reject'])->name('tickets.reject');

        Route::get('/analytics', [AdminAnalyticsController::class, 'index'])->name('analytics.index');

        Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
        Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
        Route::match(['put', 'patch'], '/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');

        Route::post('/divisions', [DivisionController::class, 'store'])->name('divisions.store');
        Route::match(['put', 'patch'], '/divisions/{division}', [DivisionController::class, 'update'])->name('divisions.update');

        Route::get('/master-data', [CategoryLocationController::class, 'index'])->name('master-data.index');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::match(['put', 'patch'], '/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');

        Route::post('/locations', [LocationController::class, 'store'])->name('locations.store');
        Route::match(['put', 'patch'], '/locations/{location}', [LocationController::class, 'update'])->name('locations.update');
    });

require __DIR__.'/auth.php';
