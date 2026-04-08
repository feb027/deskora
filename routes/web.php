<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Approvals\ApprovalController;
use App\Http\Controllers\Assets\AssetController;
use App\Http\Controllers\Reporting\ExportController;
use App\Http\Controllers\Reporting\ExportPageController;
use App\Http\Controllers\Shared\BootstrapController;
use App\Http\Controllers\Sla\SlaController;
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
    Route::get('/api/session', [BootstrapController::class, 'session'])->name('api.session');
    Route::get('/api/lookups', [BootstrapController::class, 'lookups'])->name('api.lookups');

    Route::post('/admin/users', [UserManagementController::class, 'store'])
        ->name('admin.users.store');

    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/create', [TicketController::class, 'create'])->name('tickets.create');
    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::get('/tickets/{ticket}/edit', [TicketController::class, 'edit'])->name('tickets.edit');
    Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
    Route::match(['put', 'patch'], '/tickets/{ticket}', [TicketController::class, 'update'])
        ->name('tickets.update');
    Route::post('/tickets/{ticket}/transitions', [TicketTransitionController::class, 'store'])
        ->name('tickets.transitions.store');

    Route::get('/approvals/pending', [ApprovalController::class, 'pending'])
        ->name('approvals.pending');
    Route::get('/approvals/{approvalRequest}', [ApprovalController::class, 'show'])
        ->name('approvals.show');
    Route::post('/approvals/{approvalRequest}/decisions', [ApprovalController::class, 'decide'])
        ->name('approvals.decisions.store');

    Route::get('/sla/dashboard', [SlaController::class, 'dashboard'])
        ->name('sla.dashboard');
    Route::get('/sla/breaches', [SlaController::class, 'breaches'])
        ->name('sla.breaches');
    Route::get('/api/sla/metrics', [SlaController::class, 'metricsApi'])
        ->name('api.sla.metrics');
    Route::get('/api/sla/breaches', [SlaController::class, 'breachesApi'])
        ->name('api.sla.breaches');

    Route::get('/assets', [AssetController::class, 'index'])->name('assets.index');
    Route::post('/assets', [AssetController::class, 'store'])->name('assets.store');
    Route::get('/assets/{asset}', [AssetController::class, 'show'])->name('assets.show');
    Route::get('/assets/{asset}/assignment', [AssetController::class, 'assignment'])
        ->name('assets.assignment');
    Route::post('/assets/{asset}/assign-user', [AssetController::class, 'assignUser'])
        ->name('assets.assign-user');
    Route::post('/assets/{asset}/assign-ticket', [AssetController::class, 'assignTicket'])
        ->name('assets.assign-ticket');
    Route::post('/assets/{asset}/unassign', [AssetController::class, 'unassign'])
        ->name('assets.unassign');
    Route::patch('/assets/{asset}/status', [AssetController::class, 'updateStatus'])
        ->name('assets.status.update');

    Route::get('/reports/exports/request', [ExportPageController::class, 'requestPage'])
        ->name('reports.exports.request-page');
    Route::get('/reports/exports/history', [ExportPageController::class, 'historyPage'])
        ->name('reports.exports.history-page');
    Route::get('/reports/exports/{exportJob}/download-page', [ExportPageController::class, 'downloadPage'])
        ->name('reports.exports.download-page');
    Route::get('/api/reports/exports/history', [ExportPageController::class, 'historyApi'])
        ->name('api.reports.exports.history');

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
    Route::get('/assets/create', [AssetController::class, 'create'])->name('assets.create');
