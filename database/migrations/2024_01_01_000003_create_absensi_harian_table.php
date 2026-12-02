<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('absensi_harian', function (Blueprint $t) {
            $t->id();
            $t->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $t->date('tanggal');
            $t->time('jam_masuk')->nullable();
            $t->enum('status', ['Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa']);
            $t->text('keterangan')->nullable();
            $t->enum('validasi', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
            $t->foreignId('divalidasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('divalidasi_at')->nullable();
            $t->string('catatan_validasi')->nullable();
            $t->timestamps();
            $t->unique(['siswa_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('absensi_harian');
    }
};
