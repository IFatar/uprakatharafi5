<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pengaturan')) {
            return;
        }

        // Pengaturan sederhana: satu baris per kunci (mis. jam_batas_alpa = 15:00)
        Schema::create('pengaturan', function (Blueprint $t) {
            $t->string('kunci', 50)->primary();
            $t->string('nilai')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan');
    }
};
