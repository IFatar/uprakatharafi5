<?php

namespace App\Console\Commands;

use App\Models\Absensi;
use App\Models\HariLibur;
use App\Models\Pengaturan;
use Illuminate\Console\Command;

class TandaiTidakPulang extends Command
{
    protected $signature = 'absensi:tidak-pulang';
    protected $description = 'Siswa yang hadir tapi tidak absen pulang ditandai "tidak absen pulang" (tetap dihitung hadir). 7 hari terakhir; hari ini baru diproses setelah batas absen pulang';

    public function handle()
    {
        $mulai = Pengaturan::ambil('kalender_mulai');
        $jumlah = 0;

        for ($i = 0; $i < 7; $i++) {
            $tgl = today()->subDays($i);

            if ($tgl->isWeekend()) continue;                          // Sabtu/Minggu dilewati
            if ($i == 0 && ! Pengaturan::pulangDitutup()) continue;   // hari ini baru diproses setelah batas absen pulang
            if ($mulai && $tgl->toDateString() < $mulai) continue;    // sebelum kalender libur dipakai
            if (HariLibur::bukanHariSekolah($tgl)) continue;          // hari libur

            // Hanya yang dihitung hadir (Hadir/Terlambat, tidak ditolak) dan belum punya data pulang apa pun.
            // Status tetap Hadir/Terlambat: ini hanya penanda, tidak mengurangi kehadiran.
            $jumlah += Absensi::whereDate('tanggal', $tgl->toDateString())
                ->whereIn('status', ['Hadir', 'Terlambat'])
                ->where('validasi', '!=', 'ditolak')
                ->whereNull('jam_pulang')->whereNull('status_pulang')
                ->update(['status_pulang' => 'tidak_absen', 'keterangan_pulang' => 'Otomatis: tidak absen pulang']);
        }

        $this->info("Selesai: $jumlah siswa ditandai tidak absen pulang.");
    }
}
