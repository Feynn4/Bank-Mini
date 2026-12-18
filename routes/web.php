<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\NasabahController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\TransaksiTabunganController;
use App\Http\Middleware\HanyaAdmin;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'form'])->name('login');
    Route::post('/login', [AuthController::class, 'masuk'])->name('login.proses');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'keluar'])->name('logout');
    Route::post('/ganti-akun', [AuthController::class, 'ganti'])->name('akun.ganti');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/nasabah/cari', [NasabahController::class, 'cari'])->name('nasabah.cari');

    // ---- Khusus Admin (didaftarkan SEBELUM rute {nasabah} agar /nasabah/create tidak tertangkap show) ----
    Route::middleware(HanyaAdmin::class)->group(function () {
        Route::get('/nasabah/export', [NasabahController::class, 'export'])->name('nasabah.export');
        Route::resource('nasabah', NasabahController::class)->except(['index', 'show']);
        Route::delete('/transaksi/{transaksi}', [TransaksiTabunganController::class, 'destroy'])->name('transaksi.destroy');
        Route::get('/laporan/export', [LaporanController::class, 'export'])->name('laporan.export');
        Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
        Route::put('/pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
        Route::put('/pengaturan/petugas', [PengaturanController::class, 'petugas'])->name('pengaturan.petugas');
    });

    // ---- Admin & Pengguna ----
    Route::resource('nasabah', NasabahController::class)->only(['index', 'show']);
    Route::resource('transaksi', TransaksiTabunganController::class)->only(['index', 'create', 'store', 'show']);
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
});
