<?php

use App\Http\Controllers\Web\{AkunKurirController, AuthController, DashboardController, KurirController,
    PaketController, PasswordController, PelangganController, PenugasanController,StatusPaketController};
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));

// Tamu
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.proses');
});

// Terautentikasi
Route::middleware(['auth', 'akun.aktif'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');

    // Admin dan Manajer
    Route::middleware('role:admin,manajer')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/pelanggan', [PelangganController::class, 'index'])->name('pelanggan.index');
        Route::get('/kurir', [KurirController::class, 'index'])->name('kurir.index');
    });

        // Admin saja
    Route::middleware('role:admin')->group(function () {
        Route::resource('pelanggan', PelangganController::class)->only(['create', 'store', 'edit', 'update']);

        Route::resource('kurir', KurirController::class)->only(['create', 'store', 'edit', 'update']);
        Route::post('/kurir/{kurir}/nonaktifkan', [KurirController::class, 'nonaktifkan'])->name('kurir.nonaktifkan');
        Route::post('/kurir/{kurir}/akun', [AkunKurirController::class, 'buat'])->name('kurir.akun');
        Route::post('/kurir/{kurir}/reset-password', [AkunKurirController::class, 'reset'])->name('kurir.reset-password');

        Route::post('/paket/hitung-ongkir', [PaketController::class, 'hitungOngkir'])->name('paket.hitung-ongkir');
        Route::resource('paket', PaketController::class)->only(['index', 'create', 'store', 'show']);
        Route::get('/paket/{paket}/struk', [PaketController::class, 'struk'])->name('paket.struk');

         Route::post('/paket/{paket}/transit', [StatusPaketController::class, 'transit'])->name('paket.transit');
        Route::post('/paket/{paket}/retur', [StatusPaketController::class, 'retur'])->name('paket.retur');

        Route::get('/penugasan', [PenugasanController::class, 'index'])->name('penugasan.index');
        Route::get('/paket/{paket}/penugasan', [PenugasanController::class, 'create'])->name('penugasan.create');
        Route::post('/paket/{paket}/penugasan', [PenugasanController::class, 'store'])->name('penugasan.store');
    });
});