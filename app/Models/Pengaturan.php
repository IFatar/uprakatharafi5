<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';
    protected $primaryKey = 'kunci';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];

    // Ambil nilai pengaturan; kalau belum pernah diatur, pakai nilai awal di config/absensi.php
    public static function ambil(string $kunci): ?string
    {
        return self::whereKey($kunci)->value('nilai') ?? config('absensi.' . $kunci);
    }

    public static function simpan(string $kunci, string $nilai): void
    {
        self::updateOrCreate(['kunci' => $kunci], ['nilai' => $nilai]);
    }

    // Jam-jam absensi, format "H:i" (mis. 07:00)
    public static function jamBuka(): string
    {
        return substr(self::ambil('jam_buka'), 0, 5);
    }

    public static function jamBatasTerlambat(): string
    {
        return substr(self::ambil('jam_batas_terlambat'), 0, 5);
    }

    public static function jamBatasAlpa(): string
    {
        return substr(self::ambil('jam_batas_alpa'), 0, 5);
    }

    // Jam absen pulang, format "H:i"
    public static function jamPulangBuka(): string
    {
        return substr(self::ambil('jam_pulang_buka'), 0, 5);
    }

    public static function jamPulangBatas(): string
    {
        return substr(self::ambil('jam_pulang_batas'), 0, 5);
    }

    // Pengaturan batas lokasi sekolah. 'aktif' hanya true kalau dicentang DAN koordinat sudah diisi.
    public static function lokasi(): array
    {
        $lat = self::ambil('lokasi_lat');
        $lng = self::ambil('lokasi_lng');
        $radius = (int) (self::ambil('lokasi_radius') ?: 150);

        return [
            'aktif' => self::ambil('lokasi_aktif') === '1' && is_numeric($lat) && is_numeric($lng),
            'lat' => is_numeric($lat) ? (float) $lat : null,
            'lng' => is_numeric($lng) ? (float) $lng : null,
            'radius' => $radius,
        ];
    }

    // Jarak dua titik koordinat dalam meter (rumus haversine)
    public static function jarakMeter(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371000;
        $a = deg2rad($lat2 - $lat1);
        $b = deg2rad($lng2 - $lng1);
        $h = sin($a / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($b / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($h)));
    }

    private static function detik(string $hm): int
    {
        [$h, $m] = explode(':', $hm);

        return (int) $h * 3600 + (int) $m * 60;
    }

    private static function detikWaktu($waktu): int
    {
        return $waktu->hour * 3600 + $waktu->minute * 60 + $waktu->second;
    }

    // Status berdasarkan jam: null (absen belum dibuka), Hadir, Terlambat, atau Alpa.
    // Selalu memakai jam SERVER, bukan jam HP siswa.
    public static function statusWaktu($waktu = null): ?string
    {
        $s = self::detikWaktu($waktu ?? now());

        if ($s < self::detik(self::jamBuka())) {
            return null;
        }
        if ($s > self::detik(self::jamBatasAlpa())) {
            return 'Alpa';
        }
        if ($s > self::detik(self::jamBatasTerlambat())) {
            return 'Terlambat';
        }

        return 'Hadir';
    }

    // Terlambat berapa menit dari batas terlambat
    public static function menitTelat($waktu = null): int
    {
        $s = self::detikWaktu($waktu ?? now());

        return max(0, intdiv($s - self::detik(self::jamBatasTerlambat()), 60));
    }

    // True kalau sudah LEWAT batas jam Alpa
    public static function lewatBatas($waktu = null): bool
    {
        return self::statusWaktu($waktu) === 'Alpa';
    }

    // Tahap absen pulang menurut jam SERVER:
    //   'awal'   = sebelum jam pulang dibuka (hanya bisa pulang awal dengan surat)
    //   'normal' = jam pulang dibuka s/d batas akhir (absen pulang biasa)
    //   'tutup'  = lewat batas akhir absen pulang
    public static function statusPulang($waktu = null): string
    {
        $s = self::detikWaktu($waktu ?? now());

        if ($s < self::detik(self::jamPulangBuka())) {
            return 'awal';
        }
        if ($s > self::detik(self::jamPulangBatas())) {
            return 'tutup';
        }

        return 'normal';
    }

    // True kalau absen pulang hari ini sudah ditutup
    public static function pulangDitutup($waktu = null): bool
    {
        return self::statusPulang($waktu) === 'tutup';
    }
}
