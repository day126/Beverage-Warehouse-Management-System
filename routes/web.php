<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PointRuleController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\ResepCocktailController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StockOpnameController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TransaksiStokController;
use Illuminate\Support\Facades\Route;

// ====================
// LOGIN
// ====================

Route::get(
    '/login',
    [AuthController::class, 'showLogin']
)->name('login');

Route::post(
    '/login',
    [AuthController::class, 'login']
)->middleware('throttle:5,1')->name('login.attempt');

Route::post(
    '/logout',
    [AuthController::class, 'logout']
)->name('logout');

Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])
    ->middleware('guest')->name('password.request');
Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])
    ->middleware('guest')->name('password.email');
Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])
    ->middleware('guest')->name('password.reset');
Route::post('/reset-password', [ResetPasswordController::class, 'reset'])
    ->middleware('guest')->name('password.update');

// ====================
// APLIKASI
// ====================

Route::middleware('auth')->group(function () {

    // ====================
    // DASHBOARD / STOK AKHIR
    // ====================

    Route::get(
        '/',
        [DashboardController::class, 'index']
    )->name('dashboard');

    Route::get('/pengaturan', [SettingsController::class, 'index'])
        ->middleware('can:manage-settings')->name('settings.index');
    Route::put('/pengaturan', [SettingsController::class, 'update'])
        ->middleware('can:manage-settings')->name('settings.update');
    Route::put('/pengaturan/profil-akun', [SettingsController::class, 'updateAccount'])->name('settings.account.update');
    Route::put('/pengaturan/kata-sandi', [SettingsController::class, 'updatePassword'])->name('settings.password.update');

    Route::middleware('can:manage-users')->group(function () {
        Route::post('/pengaturan/pengguna', [SettingsController::class, 'storeUser'])->name('settings.users.store');
        Route::put('/pengaturan/pengguna/{user}', [SettingsController::class, 'updateUser'])->name('settings.users.update');
        Route::delete('/pengaturan/pengguna/{user}', [SettingsController::class, 'destroyUser'])->name('settings.users.destroy');
    });

    Route::middleware('can:manage-point-rules')->group(function () {
        Route::resource('pengaturan/poin', PointRuleController::class)
            ->parameters(['poin' => 'pointRule'])
            ->except(['show'])
            ->names([
                'index' => 'settings.point-rules.index',
                'create' => 'settings.point-rules.create',
                'store' => 'settings.point-rules.store',
                'edit' => 'settings.point-rules.edit',
                'update' => 'settings.point-rules.update',
                'destroy' => 'settings.point-rules.destroy',
            ]);
    });

    // ====================
    // BARANG
    // ====================

    Route::get(
        '/barang',
        [BarangController::class, 'index']
    )->name('barang.index');

    Route::middleware('can:manage-master-data')->group(function () {
        Route::get(
            '/barang/create',
            [BarangController::class, 'create']
        )->name('barang.create');

        Route::post(
            '/barang',
            [BarangController::class, 'store']
        )->name('barang.store');

        Route::get(
            '/barang/{id}/edit',
            [BarangController::class, 'edit']
        )->name('barang.edit');

        Route::put(
            '/barang/{id}',
            [BarangController::class, 'update']
        )->name('barang.update');
    });

    Route::delete(
        '/barang/{id}',
        [BarangController::class, 'destroy']
    )->middleware('can:delete-master')->name('barang.destroy');

    // ====================
    // PERLU ORDER
    // ====================

    Route::get(
        '/monitoring-stok',
        [BarangController::class, 'monitoring']
    )->name('monitoring-stok');

    // ====================
    // RESEP COCKTAIL
    // ====================

    Route::get(
        '/resep-cocktail',
        [ResepCocktailController::class, 'index']
    )->name('resep.index');

    Route::middleware('can:manage-master-data')->group(function () {
        Route::get('/resep-cocktail/create', [ResepCocktailController::class, 'create'])->name('resep.create');
        Route::post('/resep-cocktail', [ResepCocktailController::class, 'store'])->name('resep.store');
        Route::get('/resep-cocktail/{recipe}/edit', [ResepCocktailController::class, 'edit'])->name('resep.edit');
        Route::put('/resep-cocktail/{recipe}', [ResepCocktailController::class, 'update'])->name('resep.update');
    });
    Route::delete('/resep-cocktail/{recipe}', [ResepCocktailController::class, 'destroy'])
        ->middleware('can:delete-master')->name('resep.destroy');

    // ====================
    // SUPPLIERS
    // ====================

    Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
    Route::middleware('can:manage-master-data')->group(function () {
        Route::get('/suppliers/create', [SupplierController::class, 'create'])->name('suppliers.create');
        Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::get('/suppliers/{supplier}/edit', [SupplierController::class, 'edit'])->name('suppliers.edit');
        Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
    });
    Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy'])
        ->middleware('can:delete-master')->name('suppliers.destroy');

    // ====================
    // STOCK OPNAME
    // ====================

    Route::get('/stock-opname', [StockOpnameController::class, 'index'])->name('stock-opname.index');
    Route::get('/stock-opname/create', [StockOpnameController::class, 'create'])->name('stock-opname.create');
    Route::post('/stock-opname', [StockOpnameController::class, 'store'])
        ->middleware('can:manage-operations')->name('stock-opname.store');

    // ====================
    // TRANSAKSI STOK
    // ====================

    // Riwayat transaksi
    Route::get(
        '/transaksi',
        [TransaksiStokController::class, 'index']
    )->name('transaksi.index');

    // ====================
    // BARANG MASUK
    // ====================

    Route::get(
        '/transaksi/masuk',
        [TransaksiStokController::class, 'createMasuk']
    )->name('transaksi.masuk.create');

    Route::post(
        '/transaksi/masuk',
        [TransaksiStokController::class, 'storeMasuk']
    )->middleware('can:manage-operations')->name('transaksi.masuk.store');

    // ====================
    // BARANG KELUAR
    // ====================

    Route::get(
        '/transaksi/keluar',
        [TransaksiStokController::class, 'createKeluar']
    )->name('transaksi.keluar.create');

    Route::post(
        '/transaksi/keluar',
        [TransaksiStokController::class, 'storeKeluar']
    )->middleware('can:manage-operations')->name('transaksi.keluar.store');

    // ====================
    // PURCHASE ORDER
    // ====================

    Route::post(
        '/purchase-orders',
        [PurchaseOrderController::class, 'store']
    )->middleware('can:manage-operations')->name('purchase-orders.store');

    Route::post(
        '/purchase-orders/{id}/approve',
        [PurchaseOrderController::class, 'approve']
    )->middleware('can:approve-po')->name('purchase-orders.approve');

    Route::post(
        '/purchase-orders/{id}/receive',
        [PurchaseOrderController::class, 'receive']
    )->middleware('can:approve-po')->name('purchase-orders.receive');

    Route::get(
        '/purchase-orders/csv',
        [PurchaseOrderController::class, 'exportCsv']
    )->middleware('throttle:10,1')->name('purchase-orders.csv');

    Route::get(
        '/purchase-orders/barang-perlu-order/csv',
        [PurchaseOrderController::class, 'exportNeedOrderCsv']
    )->middleware('throttle:10,1')->name('purchase-orders.need-order.csv');

    Route::get(
        '/purchase-orders/{id}/pdf',
        [PurchaseOrderController::class, 'exportPdf']
    )->middleware('throttle:10,1')->name('purchase-orders.pdf');

    // ====================
    // LAPORAN
    // ====================

    // Halaman Riwayat & Laporan Bulanan
    Route::get(
        '/laporan/transaksi',
        [LaporanController::class, 'transaksi']
    )->name('laporan.transaksi');

    // Laporan stok
    Route::get(
        '/laporan/stok',
        [LaporanController::class, 'stok']
    )->name('laporan.stok');

    // ====================
    // EXPORT LAPORAN
    // ====================

    // CSV transaksi berdasarkan bulan & tahun
    Route::get(
        '/laporan/transaksi/csv-bulan',
        [LaporanController::class, 'exportCsvBulan']
    )->middleware('throttle:10,1')->name('laporan.csv.bulan');

    // CSV seluruh riwayat transaksi
    Route::get(
        '/laporan/transaksi/csv-semua',
        [LaporanController::class, 'exportCsvSemua']
    )->middleware('throttle:10,1')->name('laporan.csv.semua');

    Route::get('/laporan/pdf/stok', [LaporanController::class, 'exportPdfStok'])
        ->middleware('throttle:10,1')->name('laporan.pdf.stok');

    Route::get('/laporan/pdf/transaksi', [LaporanController::class, 'exportPdfTransaksi'])
        ->middleware('throttle:10,1')->name('laporan.pdf.transaksi');

});
