# Ringkasan proyek: Absensi Sekolah "uprak-atharafi" (untuk dilanjutkan di chat baru)

Tempel ringkasan ini di awal chat baru, lalu unggah ZIP proyek terbaru.

## Stack dan lingkungan
- Laravel 11, MySQL, dijalankan di Laragon (Windows): `C:\laragon\www\uprak-atharafi`, `php artisan serve`.
- Tampilan Blade + Bootswatch (Cosmo) + Bootstrap Icons lewat CDN, tanpa `npm run dev`. Grafik laporan memakai Chart.js CDN.
- Bahasa antarmuka dan komentar kode: Indonesia. Pengguna butuh jawaban bahasa Indonesia, langkah jelas untuk Laragon/PowerShell.
- Asisten tidak bisa menjalankan PHP; kode hanya dicek kurung/struktur. Selalu minta pengguna menguji dan kirim pesan error.
- Ada ujian praktik (uprak): prioritaskan yang stabil dan mudah dites.

## Peran dan hak akses
- **Siswa** (~114 siswa, 4 kelas: RPL, DKV, TKR, TSM): absen kamera, ajukan izin/sakit + bukti, lihat riwayat, ganti password sendiri. TIDAK bisa mengedit data apa pun.
- **Guru piket**: satu-satunya yang memvalidasi (setujui/tolak + alasan) foto absen dan izin/sakit; bisa setujui semua foto; melihat jarak lokasi + link peta.
- **Admin**: tambah/edit/hapus/import CSV siswa (kolom password opsional, kosong = NIS), atur akun guru piket, ubah status absensi harian, atur jam, hari libur, batas lokasi, laporan.
- **Wali kelas sudah DIHAPUS** dari sistem (peran, relasi, halaman).
- Akun contoh: admin/admin123, piket/piket123, siswa = NIS/NIS.
- Fitur "Reset password" siswa sengaja dihapus (atas permintaan pengguna); password siswa diubah lewat Edit Siswa. Admin mengganti password guru piket lewat menu Guru Piket.

## Aturan bisnis
- Status ditentukan JAM SERVER: Hadir (sampai batas terlambat), Terlambat (+menit_telat), Alpa (lewat batas Alpa). Default 05:00 / 07:00 / 15:00, diubah admin di Pengaturan.
- Foto ditolak harus difoto ulang; kalau tidak diperbaiki otomatis Alpa. Siswa yang tidak melakukan apa pun otomatis Alpa (`php artisan absensi:alpa`, dijadwalkan tiap jam hari kerja; butuh `php artisan schedule:work`).
- Foto lebih dari 30 hari dihapus otomatis (`absensi:bersihkan-foto`).
- **Absen pulang**: hanya untuk siswa yang tercatat Hadir/Terlambat hari itu (tidak ditolak). Jam pulang dibuka 15:00 dan ditutup 17:00 (default, diubah admin di Pengaturan). Sebelum jam pulang dibuka siswa hanya bisa **pulang awal** (alasan Izin/Sakit/Dispensasi + surat wajib JPG/PNG/PDF maks 5 MB), langsung tercatat tanpa persetujuan, status tetap Hadir/Terlambat (tetap dihitung hadir). Absen pulang biasa memakai batas lokasi bila aktif. Yang hadir tapi tidak absen pulang ditandai "tidak absen pulang" otomatis (`absensi:tidak-pulang`, tiap jam hari kerja) dan TETAP dihitung hadir. Admin bisa mengubah data pulang per siswa di Absensi Harian (tombol Ubah pulang).
- Kehadiran = (Hadir + Terlambat) / jumlah hari sekolah. Hanya absensi berstatus validasi "disetujui" yang dihitung di laporan.
- Hari sekolah = Senin-Jumat yang bukan libur di tabel `hari_libur`. Sabtu/Minggu otomatis libur.
- Tanggal sebelum `kalender_mulai` (diisi saat migrate) tidak di-Alpa-kan massal.
- Batas lokasi (geofence): bila aktif, absen kamera ditolak di luar radius (jarak dikurangi akurasi GPS maks 100 m sebagai toleransi). Izin/Sakit tidak dibatasi.

## Fitur yang sudah ada
Absen kamera (foto distempel nama+waktu, tanpa upload galeri), izin/sakit + bukti, validasi piket, hari libur, import siswa CSV (template, validasi semua baris, NIS yang sudah ada dilewati), laporan mingguan/bulanan/semester + grafik tren/komposisi/antar kelas + export CSV + cetak, pengaturan jam, batas lokasi, ganti password sendiri (tombol di navbar), kelola akun piket.

## Database (inti)
`users` (role: admin/piket/siswa), `kelas`, `siswa` (user_id, kelas_id, no_absen, nis, nama, jenis_kelamin), `absensi_harian` (siswa_id, tanggal, jam_masuk, jam_pulang, status_pulang [normal/awal/tidak_absen], alasan_pulang, keterangan_pulang, bukti_pulang, menit_telat, status, metode, keterangan, bukti, foto, lat, lng, akurasi, jarak, validasi, divalidasi_oleh, divalidasi_at, catatan_validasi; unik siswa_id+tanggal), `pengaturan` (kunci, nilai: jam_buka, jam_batas_terlambat, jam_batas_alpa, jam_pulang_buka, jam_pulang_batas, kalender_mulai, lokasi_aktif/lat/lng/radius), `hari_libur` (tanggal unik, keterangan).

## Pemasangan
Ekstrak ZIP (Replace semua) > hapus `app\Http\Controllers\WaliController.php` > `composer install`, `php artisan config:clear`, `php artisan migrate`, `php artisan serve`. `migrate:fresh --seed` untuk database bersih.
ZIP hanya berisi file yang diubah/ditambah. File proyek asli yang tidak ada di ZIP (model Siswa, AuthController, middleware `role`, `bootstrap/app.php`, composer.json, migrasi tabel awal) harus tetap ada di proyek.

## Batasan yang diketahui
- Browser tidak bisa membuktikan foto itu foto langsung; GPS bisa dipalsukan dengan aplikasi tertentu. Karena itu validasi guru piket adalah bagian penting desain.
- Kamera dan GPS hanya jalan di HTTPS atau localhost (untuk tes via HP pakai Laragon SSL, ngrok, atau Cloudflare Tunnel).
- Import hanya CSV (belum .xlsx).

## Ide berikutnya (belum dikerjakan)
Notifikasi WhatsApp/email ke orang tua, daftar siswa sering telat/alpa untuk BK, log aktivitas admin, absen per mata pelajaran, PWA.
