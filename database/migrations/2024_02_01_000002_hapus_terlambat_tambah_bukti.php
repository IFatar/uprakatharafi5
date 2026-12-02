<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kolom bukti (path file foto/PDF surat izin atau sakit)
        if (! Schema::hasColumn('absensi_harian', 'bukti')) {
            Schema::table('absensi_harian', function (Blueprint $t) {
                $t->string('bukti')->nullable()->after('keterangan');
            });
        }

        // Status Terlambat dihapus: data lama dijadikan Hadir
        DB::table('absensi_harian')->where('status', 'Terlambat')->update(['status' => 'Hadir']);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE absensi_harian MODIFY status ENUM('Hadir','Izin','Sakit','Alpa') NOT NULL");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE absensi_harian MODIFY status ENUM('Hadir','Terlambat','Izin','Sakit','Alpa') NOT NULL");
        }

        if (Schema::hasColumn('absensi_harian', 'bukti')) {
            Schema::table('absensi_harian', function (Blueprint $t) {
                $t->dropColumn('bukti');
            });
        }
    }
};
