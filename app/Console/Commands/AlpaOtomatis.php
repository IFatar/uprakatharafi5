<?php

namespace App\Console\Commands;

use App\Models\Absensi;
use App\Models\HariLibur;
use App\Models\Pengaturan;
use App\Models\Siswa;
use Illuminate\Console\Command;

class AlpaOtomatis extends Command
{
    protected $signature = 'absensi:alpa';
    protected $description = 'Siswa yang tidak absen otomatis dicatat Alpa (7 hari terakhir, kecuali Sabtu/Minggu dan hari libur; hari ini setelah batas jam Alpa)';

    public function handle()
    {
        $mulai = Pengaturan::ambil('kalender_mulai'); // tanggal kalender libur mulai dipakai (diisi migrasi)

        for ($i = 0; $i < 7; $i++) {
            $tgl = today()->subDays($i);

            if ($tgl->isWeekend()) continue;                     // Sabtu/Minggu dilewati
            if ($i == 0 && ! Pengaturan::lewatBatas()) continue; // hari ini baru diproses setelah batas jam Alpa (diatur admin)
            if ($mulai && $tgl->toDateString() < $mulai) continue; // sebelum kalender libur dipakai: jangan di-Alpa-kan massal
            if (HariLibur::bukanHariSekolah($tgl)) continue;       // hari libur di kalender admin (menu Hari Libur)

            $tgl = $tgl->toDateString();

            // Foto/izin yang ditolak guru piket dan tidak diajukan ulang -> jadi Alpa
            Absensi::whereDate('tanggal', $tgl)->where('validasi', 'ditolak')->update([
                'status' => 'Alpa', 'menit_telat' => null, 'validasi' => 'disetujui', 'metode' => 'otomatis',
            ]);

            // Siswa yang tidak punya catatan sama sekali di hari itu -> Alpa
            Siswa::whereDoesntHave('absensi', fn ($q) => $q->whereDate('tanggal', $tgl))->get()
                ->each(fn ($s) => Absensi::create([
                    'siswa_id' => $s->id, 'tanggal' => $tgl, 'status' => 'Alpa',
                    'keterangan' => 'Otomatis: tidak absen', 'validasi' => 'disetujui', 'metode' => 'otomatis',
                ]));
        }

        $this->info('Selesai: siswa yang tidak absen sudah ditandai Alpa.');
    }
}
