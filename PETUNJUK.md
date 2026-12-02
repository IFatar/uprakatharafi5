# Aplikasi Absensi Sekolah (Laravel 11 + MySQL)

## Alur
- **Siswa** login, buka halaman **Absen**, nyalakan kamera, ambil foto diri, lalu kirim.
  Status ditentukan **jam server**: Hadir (sampai batas terlambat), Terlambat, atau Alpa (lewat batas Alpa).
- Foto masuk ke antrean **Validasi** dengan status *menunggu*. **Hanya guru piket** yang menyetujui atau menolak.
  Ditolak (mis. wajah tidak jelas) = siswa harus foto ulang; kalau tidak diperbaiki, otomatis Alpa.
- Siswa yang tidak masuk mengajukan **Izin/Sakit** + keterangan + foto/PDF bukti, juga divalidasi guru piket.
- Siswa yang tidak melakukan apa pun otomatis **Alpa** (`php artisan absensi:alpa`, dijadwalkan tiap jam hari kerja).
- **Wali kelas sudah dihapus** dari sistem.

## Hak akses
| Peran | Boleh |
|---|---|
| Siswa | Kirim absen kamera, ajukan izin/sakit, lihat riwayat sendiri, ganti password sendiri. **Tidak bisa mengubah data siswa.** |
| Guru piket | Validasi foto & izin/sakit, catat manual siswa yang belum absen, laporan. |
| Admin | Tambah/edit/hapus/**import CSV** data siswa, **kelola hari libur**, atur password siswa (kolom Password di form tambah/edit), ubah status absensi, kelola akun guru piket, **atur jam buka / batas terlambat / batas Alpa**, laporan. |

## Pengaturan waktu (menu Pengaturan, admin)
Absen dibuka jam X, batas terlambat jam Y, batas Alpa jam Z (X < Y < Z). Default 05:00, 07:00, 15:00.

## Akun contoh
| Peran | Username | Password |
|---|---|---|
| Admin | admin | admin123 |
| Guru piket | piket | piket123 |
| Siswa | NIS (mis. 242510060) | sama dengan NIS |

## Skenario uji
1. Login **admin** > Pengaturan, atur jam supaya hasilnya bisa dites (mis. batas terlambat = 5 menit dari sekarang).
2. Login siswa (NIS), tab **Absen kamera** > Buka kamera > Ambil foto > Kirim absen.
3. Login **piket** > Validasi: lihat foto (klik untuk memperbesar), Setujui atau Tolak + alasan.
4. Login siswa lagi untuk melihat status; kalau ditolak, foto ulang.
5. Login **admin** > Absensi Harian untuk mengubah status, Data Siswa untuk tambah/edit siswa.
6. Laporan Mingguan (admin/piket), Export CSV atau Cetak.

## Hari libur, import, laporan
- **Hari Libur** (admin): Sabtu/Minggu otomatis libur; libur lain diisi di menu Hari Libur (satu tanggal atau rentang). Di hari libur siswa tidak bisa absen, Alpa otomatis tidak jalan, dan hari itu tidak dihitung di laporan.
- **Import CSV** (Data Siswa): kolom `nis, nama, kelas, jenis_kelamin`; pemisah `;` atau `,` terdeteksi otomatis.
- **Laporan**: mingguan, bulanan, semester (Ganjil Jul-Des, Genap Jan-Jun) + grafik. Penyebut persen = jumlah hari sekolah (bukan hari yang kebetulan ada data).

## Batas lokasi (geofence)
Admin > Pengaturan > Batas lokasi sekolah: tekan "Pakai lokasi saya sekarang" saat di sekolah, atur radius (saran 150-300 m), aktifkan, simpan. Saat absen kamera, HP mengirim koordinat; server menolak kalau di luar radius (jarak dikurangi akurasi GPS, maks 100 m, sebagai toleransi). Izin/Sakit tidak dibatasi lokasi. Guru piket melihat jarak dan link peta di halaman Validasi. Butuh HTTPS/localhost. GPS bisa dipalsukan dengan aplikasi tertentu, jadi pemeriksaan foto oleh guru piket tetap penting.

## Database
- `users` (id, name, username, password, role: admin/piket/siswa)
- `kelas` (id, nama_kelas)
- `siswa` (id, user_id, kelas_id, no_absen, nis, nama, jenis_kelamin)
- `absensi_harian` (id, siswa_id, tanggal, jam_masuk, menit_telat, status, metode, keterangan, bukti, foto, validasi, divalidasi_oleh, divalidasi_at, catatan_validasi)
- `absensi_harian` juga punya lat, lng, akurasi, jarak (lokasi saat absen kamera)
- `hari_libur` (id, tanggal unik, keterangan)
- `pengaturan` (kunci, nilai): jam_buka, jam_batas_terlambat, jam_batas_alpa, kalender_mulai, lokasi_aktif, lokasi_lat, lokasi_lng, lokasi_radius
- Bawaan Laravel: sessions, cache, jobs, migrations. Unique: `absensi_harian(siswa_id, tanggal)`.

## Catatan teknis
- Foto dan bukti disimpan **privat** di `storage/app` dan hanya bisa dibuka lewat aplikasi oleh pemilik, admin, atau guru piket.
- Foto lebih dari 30 hari dihapus otomatis (`absensi:bersihkan-foto`, diatur di `config/absensi.php`).
- Kamera hanya jalan di HTTPS atau localhost.
- Tidak ada pilihan upload dari galeri di tombol absen, tetapi pemeriksaan keaslian foto tetap bergantung pada guru piket.
