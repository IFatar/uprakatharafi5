<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Peran wali kelas dihapus: validasi sekarang hanya oleh guru piket.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('kelas', 'wali_kelas_id')) {
            Schema::table('kelas', function (Blueprint $t) {
                if (DB::getDriverName() !== 'sqlite') {
                    $t->dropForeign(['wali_kelas_id']);
                }
                $t->dropColumn('wali_kelas_id');
            });
        }

        DB::table('users')->where('role', 'walikelas')->delete();

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('admin','piket','siswa') NOT NULL");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('admin','piket','walikelas','siswa') NOT NULL");
        }

        if (! Schema::hasColumn('kelas', 'wali_kelas_id')) {
            Schema::table('kelas', function (Blueprint $t) {
                $t->foreignId('wali_kelas_id')->nullable()->constrained('users')->nullOnDelete();
            });
        }
    }
};
