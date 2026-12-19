<?php

use App\Http\Controllers\Api\MidtransWebhookController;
use App\Http\Controllers\Api\V1\MahasiswaController;
use App\Http\Controllers\Api\V1\MembershipController;
use App\Http\Middleware\EnsureIdempotency;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::apiResource('mahasiswa', MahasiswaController::class)->except(['store']);
    Route::post('mahasiswa', [MahasiswaController::class, 'store'])
        ->middleware(EnsureIdempotency::class)
        ->name('mahasiswa.store');

    Route::get('membership-plans', [MembershipController::class, 'plans'])->name('membership-plans.index');
    Route::post('memberships', [MembershipController::class, 'store'])->name('memberships.store');
    Route::get('memberships/{membership}', [MembershipController::class, 'show'])->name('memberships.show');
    Route::post('memberships/{membership}/checkout', [MembershipController::class, 'checkout'])->name('memberships.checkout');
});

// Aliases matching Jobsheet BAB 3 endpoint table (p. 22).
Route::get('mahasiswa', [MahasiswaController::class, 'index']);
Route::get('membership-plans', [MembershipController::class, 'plans']);
Route::post('memberships', [MembershipController::class, 'store']);
Route::get('memberships/{membership}', [MembershipController::class, 'show']);

Route::post('webhooks/midtrans', [MidtransWebhookController::class, 'handle'])->name('webhooks.midtrans');
