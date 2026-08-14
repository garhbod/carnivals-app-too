<?php

use App\Http\Controllers\Tenants\TenantInvitationController;
use App\Http\Middleware\EnsureTenantMembership;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::prefix('{current_tenant}')
    ->middleware(['auth', 'verified', 'tenancy', EnsureTenantMembership::class])
    ->group(function () {
        Route::inertia('dashboard', 'Dashboard')->name('dashboard');
    });

Route::middleware(['auth'])->group(function () {
    Route::get('invitations/{invitation}/accept', [TenantInvitationController::class, 'accept'])->name('invitations.accept');
});

require __DIR__.'/settings.php';
