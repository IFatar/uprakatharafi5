<?php

return [
    // Nilai awal jam absensi. Admin mengubahnya dari web (menu Pengaturan);
    // yang dipakai adalah nilai di database, ini hanya cadangan kalau belum pernah diatur.
    'jam_buka'            => '05:00', // absen dibuka mulai jam ini
    'jam_batas_terlambat' => '07:00', // lewat jam ini = Terlambat
    'jam_batas_alpa'      => '15:00', // lewat jam ini = Alpa

    // Absen pulang. Sebelum 'jam_pulang_buka' siswa hanya bisa pulang awal (izin/sakit/dispensasi + surat);
    // lewat 'jam_pulang_batas' absen pulang ditutup dan yang belum absen pulang ditandai "tidak absen pulang".
    'jam_pulang_buka'     => '15:00', // jam pulang resmi: absen pulang biasa dibuka mulai jam ini
    'jam_pulang_batas'    => '17:00', // absen pulang ditutup lewat jam ini

    // Foto absen lebih lama dari ini (hari) dihapus otomatis oleh `php artisan absensi:bersihkan-foto`
    'simpan_foto_hari'    => 30,
];
