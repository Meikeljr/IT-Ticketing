<?php

use App\Http\Controllers\Admin\TicketController as AdminTicketController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\User\TicketController as UserTicketController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('tickets', [UserTicketController::class, 'index'])->name('tickets.index');
    Route::get('tickets/create', [UserTicketController::class, 'create'])->name('tickets.create');
    Route::post('tickets', [UserTicketController::class, 'store'])->name('tickets.store');
    Route::get('tickets/{ticket}', [UserTicketController::class, 'show'])->name('tickets.show');
});

Route::middleware(['auth', 'active', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('tickets', [AdminTicketController::class, 'index'])->name('tickets.index');
        Route::get('tickets/{ticket}', [AdminTicketController::class, 'show'])->name('tickets.show');
    });

require __DIR__.'/settings.php';
