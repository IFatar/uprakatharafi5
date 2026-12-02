<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Siswa extends Model
{
    protected $table = 'siswa';
    protected $guarded = [];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class);
    }

    public function absensi()
    {
        return $this->hasMany(Absensi::class);
    }

    // Beri nomor absen 1,2,3,... berurutan (urut abjad nama) untuk satu kelas.
    // Dipanggil setiap siswa ditambah / diubah / dihapus agar nomor tidak pernah bolong.
    public static function urutkan(int $kelasId): void
    {
        self::where('kelas_id', $kelasId)->orderBy('nama')->get()
            ->each(fn ($s, $i) => $s->update(['no_absen' => $i + 1]));
    }
}
