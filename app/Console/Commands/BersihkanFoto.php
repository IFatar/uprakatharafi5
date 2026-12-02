<?php

namespace App\Console\Commands;

use App\Models\Absensi;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class BersihkanFoto extends Command
{
    protected $signature = 'absensi:bersihkan-foto';
    protected $description = 'Hapus foto absen yang sudah lama dan sudah divalidasi (lama simpan diatur di config/absensi.php)';

    public function handle()
    {
        $hari = (int) config('absensi.simpan_foto_hari', 30);
        $batas = today()->subDays($hari)->toDateString();
        $jumlah = 0;

        Absensi::whereNotNull('foto')
            ->whereDate('tanggal', '<', $batas)
            ->where('validasi', '!=', 'menunggu')
            ->chunkById(200, function ($rows) use (&$jumlah) {
                foreach ($rows as $a) {
                    Storage::disk('local')->delete($a->foto);
                    $a->update(['foto' => null]);
                    $jumlah++;
                }
            });

        $this->info("Selesai: $jumlah foto lebih dari $hari hari dihapus.");
    }
}
