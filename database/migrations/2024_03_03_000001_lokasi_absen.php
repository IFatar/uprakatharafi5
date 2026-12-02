<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Lokasi saat absen kamera (untuk batas lokasi sekolah / geofence dan bahan pemeriksaan guru piket).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('absensi_harian', function (Blueprint $t) {
            if (! Schema::hasColumn('absensi_harian', 'lat')) {
                $t->decimal('lat', 10, 7)->nullable();
            }
            if (! Schema::hasColumn('absensi_harian', 'lng')) {
                $t->decimal('lng', 10, 7)->nullable();
            }
            if (! Schema::hasColumn('absensi_harian', 'akurasi')) {
                $t->unsignedSmallInteger('akurasi')->nullable(); // akurasi GPS (meter)
            }
            if (! Schema::hasColumn('absensi_harian', 'jarak')) {
                $t->unsignedInteger('jarak')->nullable();        // jarak ke sekolah (meter)
            }
        });
    }

    public function down(): void
    {
        Schema::table('absensi_harian', function (Blueprint $t) {
            foreach (['lat', 'lng', 'akurasi', 'jarak'] as $k) {
                if (Schema::hasColumn('absensi_harian', $k)) {
                    $t->dropColumn($k);
                }
            }
        });
    }
};
