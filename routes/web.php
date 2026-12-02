<?php

use App\Http\Controllers\AbsenController;
use App\Http\Controllers\AkunController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HariLiburController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PiketController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\SiswaImportController;
use App\Http\Controllers\ValidasiController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Semua pengguna: ganti password sendiri
    Route::get('/akun', [AkunController::class, 'index'])->name('akun');
    Route::put('/akun/password', [AkunController::class, 'password'])->name('akun.password');

    // File privat (hak akses dicek di controller: pemilik, admin, guru piket)
    Route::get('/foto/{absensi}', [AbsenController::class, 'foto'])->name('foto');
    Route::get('/bukti/{absensi}', [AbsenController::class, 'bukti'])->name('bukti');
    Route::get('/surat-pulang/{absensi}', [AbsenController::class, 'suratPulang'])->name('surat.pulang');

    // SISWA: absen kamera & izin/sakit. Siswa TIDAK bisa mengubah data apa pun selain mengirim absen.
    Route::middleware('role:siswa')->group(function () {
        Route::get('/absen', [AbsenController::class, 'index'])->name('absen');
        Route::post('/absen/kamera', [AbsenController::class, 'kamera'])->name('absen.kamera');
        Route::post('/absen/izin', [AbsenController::class, 'izin'])->name('absen.izin');
        Route::post('/absen/pulang', [AbsenController::class, 'pulang'])->name('absen.pulang');
        Route::post('/absen/pulang-awal', [AbsenController::class, 'pulangAwal'])->name('absen.pulang.awal');
    });

    // GURU PIKET: satu-satunya yang memvalidasi
    Route::middleware('role:piket')->group(function () {
        Route::get('/validasi', [ValidasiController::class, 'index'])->name('validasi.index');
        Route::post('/validasi/semua', [ValidasiController::class, 'setujuiSemua'])->name('validasi.semua');
        Route::post('/validasi/{absensi}', [ValidasiController::class, 'proses'])->name('validasi.proses');
    });

    // ADMIN + PIKET
    Route::middleware('role:admin,piket')->group(function () {
        Route::post('/absensi/manual', [ValidasiController::class, 'manual'])->name('absensi.manual');
        Route::post('/absensi/alpa', [ValidasiController::class, 'alpa'])->name('absensi.alpa');
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan');
        Route::get('/laporan/export', [LaporanController::class, 'export'])->name('laporan.export');
    });

    // ADMIN: data siswa, absensi harian, guru piket, pengaturan waktu
    Route::middleware('role:admin')->group(function () {
        Route::get('/absensi', [ValidasiController::class, 'harian'])->name('absensi.harian');
        Route::post('/absensi/pulang', [ValidasiController::class, 'ubahPulang'])->name('absensi.pulang');

        Route::resource('siswa', SiswaController::class)->parameters(['siswa' => 'siswa'])->except('show');

        // Import siswa dari CSV
        Route::get('/siswa-import', [SiswaImportController::class, 'form'])->name('siswa.import');
        Route::get('/siswa-import/template', [SiswaImportController::class, 'template'])->name('siswa.import.template');
        Route::post('/siswa-import', [SiswaImportController::class, 'proses'])->name('siswa.import.proses');

        // Kalender hari libur
        Route::get('/hari-libur', [HariLiburController::class, 'index'])->name('libur.index');
        Route::post('/hari-libur', [HariLiburController::class, 'store'])->name('libur.store');
        Route::delete('/hari-libur/{libur}', [HariLiburController::class, 'destroy'])->name('libur.destroy');

        Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan');
        Route::put('/pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
        Route::put('/pengaturan/lokasi', [PengaturanController::class, 'lokasi'])->name('pengaturan.lokasi');

        Route::get('/piket', [PiketController::class, 'index'])->name('piket.index');
        Route::post('/piket', [PiketController::class, 'store'])->name('piket.store');
        Route::put('/piket/{piket}', [PiketController::class, 'reset'])->name('piket.reset');
        Route::delete('/piket/{piket}', [PiketController::class, 'destroy'])->name('piket.destroy');
    });
});
