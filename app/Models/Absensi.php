<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Absensi extends Model
{
    protected $table = 'absensi_harian';
    protected $guarded = [];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'divalidasi_at' => 'datetime'];
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }

    // Guru piket / admin yang memvalidasi
    public function validator()
    {
        return $this->belongsTo(User::class, 'divalidasi_oleh');
    }

    // Warna badge Bootstrap untuk status (dipakai di view: $a->warna)
    public function getWarnaAttribute(): string
    {
        return [
            'Hadir' => 'success', 'Terlambat' => 'warning', 'Izin' => 'info', 'Sakit' => 'primary', 'Alpa' => 'danger',
        ][$this->status] ?? 'secondary';
    }

    // Warna badge untuk status validasi (dipakai di view: $a->warna_validasi)
    public function getWarnaValidasiAttribute(): string
    {
        return ['menunggu' => 'secondary', 'disetujui' => 'success', 'ditolak' => 'danger'][$this->validasi] ?? 'secondary';
    }

    // Teks status validasi untuk ditampilkan
    public function getTeksValidasiAttribute(): string
    {
        return ['menunggu' => 'Menunggu piket', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak'][$this->validasi] ?? '-';
    }

    // ----- Absen pulang -----
    // status_pulang: normal | awal | tidak_absen (kosong = belum absen pulang)
    public function getTeksPulangAttribute(): ?string
    {
        $jam = $this->jam_pulang ? substr($this->jam_pulang, 0, 5) : null;

        return match ($this->status_pulang) {
            'normal' => 'Pulang ' . $jam,
            'awal' => 'Pulang awal ' . $jam . ($this->alasan_pulang ? ' (' . $this->alasan_pulang . ')' : ''),
            'tidak_absen' => 'Tidak absen pulang',
            default => null,
        };
    }

    public function getWarnaPulangAttribute(): string
    {
        return ['normal' => 'success', 'awal' => 'info', 'tidak_absen' => 'secondary'][$this->status_pulang] ?? 'secondary';
    }
}
