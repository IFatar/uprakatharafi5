<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Absen pulang: jam pulang, jenis pulang (normal / awal / tidak absen), alasan + surat untuk pulang awal.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('absensi_harian', function (Blueprint $t) {
            if (! Schema::hasColumn('absensi_harian', 'jam_pulang')) {
                $t->time('jam_pulang')->nullable();
            }
            if (! Schema::hasColumn('absensi_harian', 'status_pulang')) {
                $t->string('status_pulang', 20)->nullable();      // normal | awal | tidak_absen
            }
            if (! Schema::hasColumn('absensi_harian', 'alasan_pulang')) {
                $t->string('alasan_pulang', 20)->nullable();      // Izin | Sakit | Dispensasi (khusus pulang awal)
            }
            if (! Schema::hasColumn('absensi_harian', 'keterangan_pulang')) {
                $t->string('keterangan_pulang')->nullable();
            }
            if (! Schema::hasColumn('absensi_harian', 'bukti_pulang')) {
                $t->string('bukti_pulang')->nullable();           // path surat izin pulang (disimpan privat)
            }
        });
    }

    public function down(): void
    {
        Schema::table('absensi_harian', function (Blueprint $t) {
            foreach (['jam_pulang', 'status_pulang', 'alasan_pulang', 'keterangan_pulang', 'bukti_pulang'] as $k) {
                if (Schema::hasColumn('absensi_harian', $k)) {
                    $t->dropColumn($k);
                }
            }
        });
    }
};
