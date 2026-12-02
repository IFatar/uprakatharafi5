<?php

use App\Models\Pengaturan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Kalender hari libur yang diisi admin (menggantikan tebakan "tidak ada data = libur").
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hari_libur')) {
            Schema::create('hari_libur', function (Blueprint $t) {
                $t->id();
                $t->date('tanggal')->unique();
                $t->string('keterangan', 100);
                $t->timestamps();
            });
        }

        // Tanggal SEBELUM kalender dipakai tidak akan di-Alpa-kan otomatis secara massal
        // (supaya hari libur lama yang belum sempat diisi tidak membuat semua siswa jadi Alpa).
        if (Schema::hasTable('pengaturan') && ! DB::table('pengaturan')->where('kunci', 'kalender_mulai')->exists()) {
            Pengaturan::simpan('kalender_mulai', today()->toDateString());
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hari_libur');

        if (Schema::hasTable('pengaturan')) {
            DB::table('pengaturan')->where('kunci', 'kalender_mulai')->delete();
        }
    }
};
