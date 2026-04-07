<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Reporting\ExportController;
use App\Http\Controllers\Tickets\TicketController;
use App\Http\Controllers\Tickets\TicketTransitionController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::post('/admin/users', [UserManagementController::class, 'store'])
        ->name('admin.users.store');

    Route::resource('tickets', TicketController::class)->only(['index', 'store', 'update']);
    Route::post('/tickets/{ticket}/transitions', [TicketTransitionController::class, 'store'])
        ->name('tickets.transitions.store');
    Route::post('/reports/exports', [ExportController::class, 'store'])
        ->name('reports.exports.store');
    Route::get('/reports/exports/{exportJob}', [ExportController::class, 'show'])
        ->name('reports.exports.show');
    Route::get('/reports/exports/{exportJob}/download', [ExportController::class, 'download'])
        ->middleware('signed')
        ->name('reports.exports.download');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
