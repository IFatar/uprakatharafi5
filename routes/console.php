<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Siswa yang tidak absen otomatis Alpa (hari kerja; hari ini baru diproses setelah batas jam Alpa)
Schedule::command('absensi:alpa')->weekdays()->hourly();

// Yang hadir tapi tidak absen pulang ditandai (tetap dihitung hadir; hari ini baru diproses setelah batas absen pulang)
Schedule::command('absensi:tidak-pulang')->weekdays()->hourly();

// Foto absen lama dihapus (privasi + hemat ruang)
Schedule::command('absensi:bersihkan-foto')->dailyAt('01:00');
