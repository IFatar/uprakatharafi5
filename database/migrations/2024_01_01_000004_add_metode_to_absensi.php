<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('absensi_harian', function (Blueprint $t) {
            $t->string('metode', 10)->nullable()->after('status');   // qr / izin / manual / otomatis
        });
    }

    public function down(): void
    {
        Schema::table('absensi_harian', function (Blueprint $t) {
            $t->dropColumn('metode');
        });
    }
};
