<?php

namespace App\Console\Commands;

use App\Models\Absensi;
use App\Models\HariLibur;
use App\Models\Pengaturan;
use App\Models\Siswa;
use Illuminate\Console\Command;

class IsiDataContoh extends Command
{
    protected $signature = 'absensi:contoh {hari=7 : jumlah hari sekolah terakhir sebelum hari ini yang diisi (1-60)} {--hapus : hapus semua data contoh}';
    protected $description = 'Isi data absensi CONTOH (acak) untuk beberapa hari sekolah terakhir, termasuk data pulang. Hanya untuk uji coba; hapus dengan --hapus';

    public function handle()
    {
        // Semua data contoh ditandai metode = 'contoh', jadi mudah dihapus tanpa menyentuh data asli
        if ($this->option('hapus')) {
            $n = Absensi::where('metode', 'contoh')->delete();
            $this->info("$n data contoh dihapus.");

            return self::SUCCESS;
        }

        $hari = max(1, min(60, (int) $this->argument('hari')));
        $idSiswa = Siswa::pluck('id');
        if ($idSiswa->isEmpty()) {
            $this->error('Belum ada siswa. Tambahkan siswa dulu (atau jalankan seeder).');

            return self::FAILURE;
        }

        // Kumpulkan N hari sekolah terakhir SEBELUM hari ini (lewati Sabtu/Minggu dan hari libur)
        $daftarTanggal = [];
        $t = today()->subDay();
        for ($i = 0; $i < 150 && count($daftarTanggal) < $hari; $i++) {
            if (! HariLibur::bukanHariSekolah($t)) {
                $daftarTanggal[] = $t->toDateString();
            }
            $t = $t->copy()->subDay();
        }

        // Jam-jam dari Pengaturan (dalam detik sejak tengah malam)
        $buka = $this->detik(Pengaturan::jamBuka());
        $terlambat = $this->detik(Pengaturan::jamBatasTerlambat());
        $alpa = $this->detik(Pengaturan::jamBatasAlpa());
        $pulangBuka = $this->detik(Pengaturan::jamPulangBuka());
        $pulangBatas = $this->detik(Pengaturan::jamPulangBatas());

        $jumlah = ['Hadir' => 0, 'Terlambat' => 0, 'Izin' => 0, 'Sakit' => 0, 'Alpa' => 0];
        $pulangJml = ['normal' => 0, 'awal' => 0, 'tidak_absen' => 0];
        $dilewati = 0;

        foreach ($daftarTanggal as $tgl) {
            $sudah = array_flip(Absensi::whereDate('tanggal', $tgl)->pluck('siswa_id')->all());

            foreach ($idSiswa as $id) {
                if (isset($sudah[$id])) {      // siswa yang sudah punya catatan di tanggal itu tidak ditimpa
                    $dilewati++;
                    continue;
                }

                $r = mt_rand(1, 100);
                $status = $r <= 76 ? 'Hadir' : ($r <= 86 ? 'Terlambat' : ($r <= 90 ? 'Izin' : ($r <= 95 ? 'Sakit' : 'Alpa')));

                $data = [
                    'siswa_id' => $id, 'tanggal' => $tgl, 'status' => $status,
                    'metode' => 'contoh', 'validasi' => 'disetujui',
                ];

                $masuk = null;
                if ($status === 'Hadir') {
                    $masuk = mt_rand($buka, max($buka, $terlambat));
                    $data['jam_masuk'] = $this->jam($masuk);
                } elseif ($status === 'Terlambat') {
                    $awal = $terlambat + 60;
                    $masuk = mt_rand($awal, max($awal, min($alpa - 60, $terlambat + 45 * 60)));
                    $data['jam_masuk'] = $this->jam($masuk);
                    $data['menit_telat'] = intdiv($masuk - $terlambat, 60);
                    $data['keterangan'] = 'Terlambat ' . $data['menit_telat'] . ' menit';
                } elseif ($status === 'Izin') {
                    $data['keterangan'] = 'Contoh: keperluan keluarga';
                } elseif ($status === 'Sakit') {
                    $data['keterangan'] = 'Contoh: demam';
                } else {
                    $data['keterangan'] = 'Contoh: tanpa keterangan';
                }

                // Data pulang hanya untuk yang hadir
                if ($masuk !== null) {
                    $p = mt_rand(1, 100);
                    $awalLo = $masuk + 1800;
                    $awalHi = $pulangBuka - 300;

                    if ($p <= 75 || $awalHi <= $awalLo && $p <= 85) {
                        $data += ['status_pulang' => 'normal', 'jam_pulang' => $this->jam(mt_rand($pulangBuka, min($pulangBatas, $pulangBuka + 40 * 60)))];
                        $pulangJml['normal']++;
                    } elseif ($p <= 85) {
                        $alasan = ['Izin', 'Sakit', 'Dispensasi'][mt_rand(0, 2)];
                        $data += [
                            'status_pulang' => 'awal', 'alasan_pulang' => $alasan,
                            'jam_pulang' => $this->jam(mt_rand($awalLo, $awalHi)),
                            'keterangan_pulang' => 'Contoh: pulang awal (' . $alasan . ')',
                        ];
                        $pulangJml['awal']++;
                    } else {
                        $data += ['status_pulang' => 'tidak_absen', 'keterangan_pulang' => 'Otomatis: tidak absen pulang'];
                        $pulangJml['tidak_absen']++;
                    }
                }

                Absensi::create($data);
                $jumlah[$status]++;
            }
        }

        $this->info('Selesai. Tanggal diisi: ' . count($daftarTanggal) . ' hari sekolah (' . ($daftarTanggal ? end($daftarTanggal) . ' s/d ' . $daftarTanggal[0] : '-') . ').');
        $this->line('Status   : ' . collect($jumlah)->map(fn ($n, $k) => "$k $n")->implode(', '));
        $this->line('Pulang   : normal ' . $pulangJml['normal'] . ', awal ' . $pulangJml['awal'] . ', tidak absen ' . $pulangJml['tidak_absen']);
        if ($dilewati) {
            $this->line("Dilewati : $dilewati catatan (sudah ada, tidak ditimpa).");
        }
        $this->comment('Hapus data contoh dengan: php artisan absensi:contoh --hapus');

        return self::SUCCESS;
    }

    private function detik(string $hm): int
    {
        [$h, $m] = explode(':', $hm);

        return (int) $h * 3600 + (int) $m * 60;
    }

    private function jam(int $detik): string
    {
        return gmdate('H:i:s', max(0, $detik));
    }
}