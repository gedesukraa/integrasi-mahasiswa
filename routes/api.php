<?php

use App\Http\Controllers\Api\V1\MahasiswaController;
use App\Http\Middleware\EnsureIdempotency;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::apiResource('mahasiswa', MahasiswaController::class)->except(['store']);
    Route::post('mahasiswa', [MahasiswaController::class, 'store'])
        ->middleware(EnsureIdempotency::class)
        ->name('mahasiswa.store');
});
