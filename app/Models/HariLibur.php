<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Model;

class HariLibur extends Model
{
    protected $table = 'hari_libur';
    protected $guarded = [];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    // Daftar libur di rentang tanggal: ['2026-12-25' => 'Hari Natal', ...]
    public static function daftar($awal, $akhir): array
    {
        return self::whereBetween('tanggal', [Carbon::parse($awal)->toDateString(), Carbon::parse($akhir)->toDateString()])
            ->get()
            ->mapWithKeys(fn ($h) => [$h->tanggal->toDateString() => $h->keterangan])
            ->all();
    }

    // Alasan kenapa tanggal itu BUKAN hari sekolah (null kalau hari sekolah biasa)
    public static function bukanHariSekolah($tanggal): ?string
    {
        $t = Carbon::parse($tanggal);

        if ($t->isWeekend()) {
            return 'Akhir pekan';
        }

        return self::whereDate('tanggal', $t->toDateString())->value('keterangan');
    }

    // Daftar tanggal hari sekolah (Senin-Jumat yang bukan libur) di rentang ini, format Y-m-d
    public static function hariSekolah($awal, $akhir): array
    {
        $awal = Carbon::parse($awal)->startOfDay();
        $akhir = Carbon::parse($akhir)->startOfDay();
        if ($awal->gt($akhir)) {
            return [];
        }

        $libur = self::daftar($awal, $akhir);
        $hasil = [];
        foreach (CarbonPeriod::create($awal, $akhir) as $d) {
            if ($d->isWeekend() || isset($libur[$d->toDateString()])) {
                continue;
            }
            $hasil[] = $d->toDateString();
        }

        return $hasil;
    }
}
