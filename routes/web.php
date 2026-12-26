<?php

use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PakaianController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\PembayaranPembelianController;
use App\Http\Controllers\PembayaranPenjualanController;
use App\Http\Controllers\PembelianController;
use App\Http\Controllers\PenjualanController;
use App\Http\Controllers\ReturController;
use App\Http\Controllers\SupplierController;
use App\Services\DashboardService;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/', [LoginController::class, 'index'])->name('login');
    Route::post('/', [LoginController::class, 'attempt'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', fn (DashboardService $service) => view('pages.dashboard', $service->build()))->name('dashboard');

    Route::resource('pakaian', PakaianController::class)->except(['show', 'create', 'store', 'edit']);
    Route::resource('pelanggan', PelangganController::class)->except(['show', 'create', 'edit']);
    Route::resource('supplier', SupplierController::class)->except(['show', 'create', 'edit']);

    Route::resource('pembelian', PembelianController::class);
    Route::resource('pembayaran-pembelian', PembayaranPembelianController::class)
        ->except(['show', 'create', 'edit'])
        ->names('pembayaran-pembelian');

    Route::resource('penjualan', PenjualanController::class);
    Route::resource('pembayaran-penjualan', PembayaranPenjualanController::class)
        ->except(['show', 'create', 'edit'])
        ->names('pembayaran-penjualan');

    Route::resource('retur', ReturController::class);

    Route::prefix('laporan')->name('laporan.')->group(function () {
        Route::get('/', [LaporanController::class, 'index'])->name('index');
        Route::get('/penjualan', [LaporanController::class, 'penjualan'])->name('penjualan');
        Route::get('/pembelian', [LaporanController::class, 'pembelian'])->name('pembelian');
        Route::get('/buku-harian', [LaporanController::class, 'bukuHarian'])->name('buku-harian');
        Route::get('/semua-transaksi', [LaporanController::class, 'semuaTransaksi'])->name('semua-transaksi');
        Route::get('/laba-rugi', [LaporanController::class, 'labaRugi'])->name('laba-rugi');
        Route::get('/semua-pihak', [LaporanController::class, 'semuaPihak'])->name('semua-pihak');
        Route::get('/supplier', [LaporanController::class, 'supplier'])->name('supplier');
        Route::get('/pelanggan', [LaporanController::class, 'pelanggan'])->name('pelanggan');
        Route::get('/stok-pakaian', [LaporanController::class, 'stokPakaian'])->name('stok-pakaian');
    });

    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
});
