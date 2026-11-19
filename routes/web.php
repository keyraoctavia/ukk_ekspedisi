<?php

use App\Http\Controllers\Web\{
    AkunKurirController,
    AuthController,
    CodController,
    DashboardController,
    ImporController,
    KurirController,
    LaporanController,
    PaketController,
    PasswordController,
    PelangganController,
    PenugasanController,
    StatusPaketController,
    TarifController,
    TrackingController,
};
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));

// Publik
Route::get('/cek-resi', [TrackingController::class, 'index'])
    ->middleware('throttle:30,1')
    ->name('tracking.index');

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
        Route::get('/tarif', [TarifController::class, 'index'])->name('tarif.index');
    });

    // Manajer saja
    Route::middleware('role:manajer')->group(function () {
        Route::put('/tarif/{tarif}', [TarifController::class, 'update'])->name('tarif.update');
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/rekap-cod', [LaporanController::class, 'rekapCod'])->name('laporan.rekap-cod');
        Route::get('/laporan/performa-kurir', [LaporanController::class, 'performaKurir'])->name('laporan.performa-kurir');
    });

    // Admin saja
    Route::middleware('role:admin')->group(function () {
        // Pelanggan
        Route::resource('pelanggan', PelangganController::class)->only(['create', 'store', 'edit', 'update']);
        Route::post('/pelanggan/cepat', [PelangganController::class, 'storeCepat'])->name('pelanggan.cepat');   // JSON, dipakai form input paket

        // Kurir dan akun kurir
        Route::resource('kurir', KurirController::class)->only(['create', 'store', 'edit', 'update']);
        Route::post('/kurir/{kurir}/nonaktifkan', [KurirController::class, 'nonaktifkan'])->name('kurir.nonaktifkan');
        Route::post('/kurir/{kurir}/akun', [AkunKurirController::class, 'buat'])->name('kurir.akun');
        Route::post('/kurir/{kurir}/reset-password', [AkunKurirController::class, 'reset'])->name('kurir.reset-password');

        // Paket (hitung-ongkir HARUS sebelum resource agar tidak tertangkap {paket})
        Route::post('/paket/hitung-ongkir', [PaketController::class, 'hitungOngkir'])->name('paket.hitung-ongkir');
        Route::resource('paket', PaketController::class)->only(['index', 'create', 'store', 'show']);
        Route::get('/paket/{paket}/struk', [PaketController::class, 'struk'])->name('paket.struk');

        // Status paket
        Route::post('/paket/{paket}/transit', [StatusPaketController::class, 'transit'])->name('paket.transit');
        Route::post('/paket/{paket}/retur', [StatusPaketController::class, 'retur'])->name('paket.retur');
        Route::get('/paket/{paket}/berat', [PaketController::class, 'berat'])->name('paket.berat');
Route::put('/paket/{paket}/berat', [PaketController::class, 'simpanBerat'])->name('paket.berat.simpan');

        // Penugasan kurir
        Route::get('/penugasan', [PenugasanController::class, 'index'])->name('penugasan.index');
        Route::get('/paket/{paket}/penugasan', [PenugasanController::class, 'create'])->name('penugasan.create');
        Route::post('/paket/{paket}/penugasan', [PenugasanController::class, 'store'])->name('penugasan.store');

        // COD
        Route::get('/cod', [CodController::class, 'index'])->name('cod.index');
        Route::post('/cod/{paket}/setor', [CodController::class, 'setor'])->name('cod.setor');

        // Impor data awal
        Route::get('/impor', [ImporController::class, 'index'])->name('impor.index');
        Route::post('/impor', [ImporController::class, 'store'])->name('impor.store');
    });
});