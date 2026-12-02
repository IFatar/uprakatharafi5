<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Absen lewat kamera (kolom foto), status Terlambat kembali (dengan lama telat dalam menit).
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('absensi_harian', 'foto')) {
            Schema::table('absensi_harian', function (Blueprint $t) {
                $t->string('foto')->nullable()->after('bukti');
            });
        }

        if (! Schema::hasColumn('absensi_harian', 'menit_telat')) {
            Schema::table('absensi_harian', function (Blueprint $t) {
                $t->unsignedSmallInteger('menit_telat')->nullable()->after('jam_masuk');
            });
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE absensi_harian MODIFY status ENUM('Hadir','Terlambat','Izin','Sakit','Alpa') NOT NULL");
        }
    }

    public function down(): void
    {
        DB::table('absensi_harian')->where('status', 'Terlambat')->update(['status' => 'Hadir']);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE absensi_harian MODIFY status ENUM('Hadir','Izin','Sakit','Alpa') NOT NULL");
        }

        Schema::table('absensi_harian', function (Blueprint $t) {
            if (Schema::hasColumn('absensi_harian', 'foto')) {
                $t->dropColumn('foto');
            }
            if (Schema::hasColumn('absensi_harian', 'menit_telat')) {
                $t->dropColumn('menit_telat');
            }
        });
    }
};
