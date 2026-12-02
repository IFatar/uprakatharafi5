<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('siswa', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $t->foreignId('kelas_id')->constrained('kelas');
            $t->unsignedInteger('no_absen');
            $t->string('nis', 20)->unique();
            $t->string('nama', 100);
            $t->enum('jenis_kelamin', ['L', 'P']);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('siswa');
    }
};
