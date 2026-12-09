<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\TransaksiStokController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Login
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])
    ->middleware('guest')->name('password.request');
Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])
    ->middleware('guest')->name('password.email');
Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])
    ->middleware('guest')->name('password.reset');
Route::post('/reset-password', [ResetPasswordController::class, 'reset'])
    ->middleware('guest')->name('password.update');

Route::middleware('auth')->group(function () {

    // Dashboard (semua aktor)
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Periksa Stock + peringatan stok menipis (semua aktor)
    Route::get('/barang', [BarangController::class, 'index'])->name('barang.index');

    // Kelola Barang (Manajer Operasional & Head Bar)
    Route::middleware('can:manage-master-data')->group(function () {
        Route::get('/kelola-barang', [BarangController::class, 'manage'])->name('kelola-barang.index');
        Route::get('/barang/create', [BarangController::class, 'create'])->name('barang.create');
        Route::post('/barang', [BarangController::class, 'store'])->name('barang.store');
        Route::get('/barang/{barang}/edit', [BarangController::class, 'edit'])->name('barang.edit');
        Route::put('/barang/{barang}', [BarangController::class, 'update'])->name('barang.update');
        Route::delete('/barang/{barang}', [BarangController::class, 'destroy'])->name('barang.destroy');
    });

    // Kelola Pengguna (Manajer Operasional)
    Route::middleware('can:manage-users')->group(function () {
        Route::resource('pengguna', UserController::class)->only(['index', 'store', 'update', 'destroy']);
    });

    // Lihat Riwayat Transaksi (semua aktor)
    Route::get('/transaksi', [TransaksiStokController::class, 'index'])->name('transaksi.index');
    Route::post('/transaksi/{transaksi}/batal', [TransaksiStokController::class, 'cancel'])
        ->middleware('can:manage-master-data')->name('transaksi.cancel');

    // Barang Keluar (Bartender & Head Bar)
    Route::middleware('can:record-stock-out')->group(function () {
        Route::get('/transaksi/keluar', [TransaksiStokController::class, 'createKeluar'])->name('transaksi.keluar.create');
        Route::post('/transaksi/keluar', [TransaksiStokController::class, 'storeKeluar'])->name('transaksi.keluar.store');
    });

    // Barang Masuk (Manajer Operasional & Head Bar)
    Route::middleware('can:record-stock-in')->group(function () {
        Route::get('/transaksi/masuk', [TransaksiStokController::class, 'createMasuk'])->name('transaksi.masuk.create');
        Route::post('/transaksi/masuk', [TransaksiStokController::class, 'storeMasuk'])->name('transaksi.masuk.store');
    });

    // Laporan (Manajer Operasional & Head Bar; akses per jenis laporan dicek di controller)
    Route::middleware('can:access-laporan')->group(function () {
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/{type}', [LaporanController::class, 'show'])
            ->middleware('throttle:30,1')->name('laporan.show');
        Route::post('/laporan-selisih-stok/stok-fisik', [LaporanController::class, 'updateStokFisik'])
            ->middleware('can:update-stok-fisik')->name('laporan.stok-fisik.update');
    });
});
