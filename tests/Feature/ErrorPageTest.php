<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

test('a missing page renders the custom 404 view', function () {
    config(['app.debug' => false]);

    $this->get('/halaman-yang-tidak-ada')
        ->assertNotFound()
        ->assertSee('Halaman tidak ditemukan');
});

test('an unauthorized admin area renders the custom 403 view', function () {
    config(['app.debug' => false]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.tickets.index'))
        ->assertForbidden()
        ->assertSee('Akses ditolak');
});

test('a server error renders the custom 500 view when debug is disabled', function () {
    config(['app.debug' => false]);

    Route::get('/uji-error-500', function () {
        throw new RuntimeException('Uji kegagalan server.');
    });

    $this->get('/uji-error-500')
        ->assertStatus(500)
        ->assertSee('Terjadi kesalahan pada server');
});
