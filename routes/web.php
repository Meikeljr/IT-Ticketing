<?php

use App\Http\Controllers\Admin\MasterDataController;
use App\Http\Controllers\Admin\NotificationLogController as AdminNotificationLogController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\TicketController as AdminTicketController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\TicketAttachmentController;
use App\Http\Controllers\User\TicketController as UserTicketController;
use App\Http\Controllers\User\TicketRatingController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware('guest')->group(function () {
    Route::get('invitation/{user}/{token}', [InvitationController::class, 'show'])->name('invitation.show');
    Route::post('invitation/{user}/{token}', [InvitationController::class, 'accept'])->name('invitation.accept');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('tickets', [UserTicketController::class, 'index'])->name('tickets.index');
    Route::get('tickets/create', [UserTicketController::class, 'create'])->name('tickets.create');
    Route::post('tickets', [UserTicketController::class, 'store'])->name('tickets.store');
    Route::get('tickets/{ticket}', [UserTicketController::class, 'show'])->name('tickets.show');
    Route::post('tickets/{ticket}/rating', [TicketRatingController::class, 'store'])->name('tickets.rating.store');
    Route::get('tickets/{ticket}/attachments/{attachment}', [TicketAttachmentController::class, 'download'])
        ->name('tickets.attachments.download');
});

Route::middleware(['auth', 'active', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('tickets', [AdminTicketController::class, 'index'])->name('tickets.index');
        Route::get('tickets/export', [AdminTicketController::class, 'export'])->name('tickets.export');
        Route::get('tickets/create', [AdminTicketController::class, 'create'])->name('tickets.create');
        Route::post('tickets', [AdminTicketController::class, 'store'])->name('tickets.store');
        Route::delete('tickets/{ticket}', [AdminTicketController::class, 'destroy'])->name('tickets.destroy');
        Route::get('tickets/{ticket}', [AdminTicketController::class, 'show'])->name('tickets.show');
        Route::patch('tickets/{ticket}/status', [AdminTicketController::class, 'updateStatus'])->name('tickets.status');
        Route::patch('tickets/{ticket}/priority', [AdminTicketController::class, 'updatePriority'])->name('tickets.priority');
        Route::post('tickets/{ticket}/activities', [AdminTicketController::class, 'storeActivity'])->name('tickets.activities');
        Route::post('tickets/{ticket}/resolve', [AdminTicketController::class, 'resolve'])->name('tickets.resolve');

        Route::get('notifications', [AdminNotificationLogController::class, 'index'])->name('notifications.index');
        Route::delete('notifications', [AdminNotificationLogController::class, 'clear'])->name('notifications.clear');
        Route::post('notifications/{notificationLog}/retry', [AdminNotificationLogController::class, 'retry'])->name('notifications.retry');

        Route::get('reports', [AdminReportController::class, 'index'])->name('reports.index');
        Route::get('reports/export', [AdminReportController::class, 'export'])->name('reports.export');
        Route::get('reports/print', [AdminReportController::class, 'print'])->name('reports.print');

        Route::get('users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('users', [AdminUserController::class, 'store'])->name('users.store');
        Route::patch('users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::patch('users/{user}/toggle-active', [AdminUserController::class, 'toggleActive'])->name('users.toggle-active');
        Route::post('users/{user}/resend-invitation', [AdminUserController::class, 'resendInvitation'])
            ->middleware('throttle:invitation-resend')
            ->name('users.resend-invitation');
        Route::post('users/{user}/send-password-reset', [AdminUserController::class, 'sendPasswordReset'])
            ->middleware('throttle:password-reset')
            ->name('users.send-password-reset');

        Route::get('master-data', [MasterDataController::class, 'index'])->name('master-data.index');
        Route::post('master-data/departments', [MasterDataController::class, 'storeDepartment'])->name('departments.store');
        Route::patch('master-data/departments/{department}', [MasterDataController::class, 'updateDepartment'])->name('departments.update');
        Route::delete('master-data/departments/{department}', [MasterDataController::class, 'destroyDepartment'])->name('departments.destroy');

        Route::post('master-data/categories', [MasterDataController::class, 'storeCategory'])->name('categories.store');
        Route::patch('master-data/categories/{category}', [MasterDataController::class, 'updateCategory'])->name('categories.update');
        Route::delete('master-data/categories/{category}', [MasterDataController::class, 'destroyCategory'])->name('categories.destroy');

        Route::post('master-data/it-personnel', [MasterDataController::class, 'storeItPersonnel'])->name('it-personnel.store');
        Route::patch('master-data/it-personnel/{itPersonnel}', [MasterDataController::class, 'updateItPersonnel'])->name('it-personnel.update');
        Route::delete('master-data/it-personnel/{itPersonnel}', [MasterDataController::class, 'destroyItPersonnel'])->name('it-personnel.destroy');
    });

require __DIR__.'/settings.php';
