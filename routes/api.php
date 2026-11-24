<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CodController;
use App\Http\Controllers\Api\LupaPasswordController;
use App\Http\Controllers\Api\PengantaranController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login');

    // O5: lupa password lewat email (publik)
    Route::post('/lupa-password', [LupaPasswordController::class, 'minta'])->middleware('throttle:5,1')->name('lupa-password');
    Route::post('/reset-password', [LupaPasswordController::class, 'reset'])->middleware('throttle:10,1')->name('reset-password');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        Route::middleware(['akun.aktif', 'role:kurir'])->group(function () {
            Route::get('/me', [AuthController::class, 'me'])->name('me');
            Route::post('/password', [AuthController::class, 'ubahPassword'])->name('password');

            // endpoint di bawah ini ditolak selama kurir belum mengganti password sementara
            Route::middleware('password.changed')->group(function () {
                Route::get('/paket', [PengantaranController::class, 'index'])->name('paket.index');
                Route::get('/paket/{paket}', [PengantaranController::class, 'show'])->name('paket.show');
                Route::post('/paket/{paket}/terkirim', [PengantaranController::class, 'terkirim'])->name('paket.terkirim');
                Route::post('/paket/{paket}/gagal-kirim', [PengantaranController::class, 'gagalKirim'])->name('paket.gagal');
                Route::get('/cod', [CodController::class, 'index'])->name('cod');
                Route::put('/email', [AuthController::class, 'ubahEmail'])->name('email');
            });
        });
    });
});