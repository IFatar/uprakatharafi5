<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\HariLibur;
use App\Models\Pengaturan;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AbsenController extends Controller
{
    private function siswa(): Siswa
    {
        $siswa = auth()->user()->siswa;
        abort_unless($siswa, 404, 'Data siswa tidak ditemukan.');

        return $siswa;
    }

    // Halaman siswa: absen lewat kamera / ajukan izin-sakit
    public function index()
    {
        $siswa = $this->siswa();
        $siswa->load('kelas');

        $hariIni = Absensi::where('siswa_id', $siswa->id)->whereDate('tanggal', today())->first();
        $riwayat = Absensi::where('siswa_id', $siswa->id)->orderByDesc('tanggal')->limit(40)->get();

        $bulanIni = $riwayat->where('validasi', 'disetujui')->filter(fn ($a) => $a->tanggal->isSameMonth(today()));
        $ringkas = collect(['Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa'])
            ->mapWithKeys(fn ($s) => [$s => $bulanIni->where('status', $s)->count()]);

        $jam = [
            'buka' => Pengaturan::jamBuka(),
            'terlambat' => Pengaturan::jamBatasTerlambat(),
            'alpa' => Pengaturan::jamBatasAlpa(),
        ];
        $statusSekarang = Pengaturan::statusWaktu();   // null / Hadir / Terlambat / Alpa
        $lokasi = Pengaturan::lokasi();                // batas lokasi sekolah (geofence)
        $liburHariIni = HariLibur::bukanHariSekolah(today()); // null = hari sekolah
        $bisaKirim = ! $liburHariIni && (! $hariIni || $hariIni->validasi === 'ditolak'); // yang ditolak boleh mengajukan ulang

        // Absen pulang: hanya untuk yang tercatat hadir hari ini, belum absen pulang, dan absen pulang belum ditutup
        $statusPulang = Pengaturan::statusPulang();    // awal / normal / tutup
        $jamPulang = ['buka' => Pengaturan::jamPulangBuka(), 'batas' => Pengaturan::jamPulangBatas()];
        $hadirHariIni = $hariIni && in_array($hariIni->status, ['Hadir', 'Terlambat'], true) && $hariIni->validasi !== 'ditolak';
        $bisaPulang = ! $liburHariIni && $hadirHariIni && ! $hariIni->jam_pulang && $statusPulang !== 'tutup';

        return view('absen', compact('siswa', 'hariIni', 'riwayat', 'ringkas', 'jam', 'statusSekarang', 'bisaKirim', 'liburHariIni', 'lokasi',
            'statusPulang', 'jamPulang', 'hadirHariIni', 'bisaPulang'));
    }

    // Siswa kirim foto dari kamera -> status ditentukan JAM SERVER, lalu menunggu validasi guru piket
    public function kamera(Request $request)
    {
        $request->validate(['foto' => 'required|string'], ['foto.required' => 'Ambil foto dulu sebelum mengirim absen.']);
        $siswa = $this->siswa();

        if ($alasan = HariLibur::bukanHariSekolah(today())) {
            return back()->with('error', "Hari ini libur ($alasan), tidak perlu absen.");
        }

        if ($this->sudahAbsen($siswa)) {
            return back()->with('error', 'Kamu sudah absen hari ini.');
        }

        $sekarang = now();
        $status = Pengaturan::statusWaktu($sekarang);
        if ($status === null) {
            return back()->with('error', 'Absen belum dibuka. Absen dibuka mulai jam ' . Pengaturan::jamBuka() . '.');
        }

        // Batas lokasi sekolah: dicek SEBELUM foto disimpan
        $posisi = [];
        $lokasi = Pengaturan::lokasi();
        if ($lokasi['aktif']) {
            $v = $request->validate([
                'lat' => 'required|numeric|between:-90,90',
                'lng' => 'required|numeric|between:-180,180',
                'akurasi' => 'nullable|numeric|min:0',
            ], [
                'lat.required' => 'Lokasi belum didapat. Nyalakan GPS dan izinkan lokasi di browser, lalu ambil foto ulang.',
                'lng.required' => 'Lokasi belum didapat. Nyalakan GPS dan izinkan lokasi di browser, lalu ambil foto ulang.',
            ]);
            $akurasi = (float) ($v['akurasi'] ?? 0);
            $jarak = Pengaturan::jarakMeter((float) $v['lat'], (float) $v['lng'], $lokasi['lat'], $lokasi['lng']);

            // Toleransi: kurangi jarak dengan akurasi GPS (maksimal 100 m) supaya GPS yang meleset di dalam gedung tidak ditolak
            if ($jarak - min($akurasi, 100) > $lokasi['radius']) {
                return back()->with('error', 'Kamu terdeteksi sekitar ' . round($jarak) . ' m dari sekolah. Absen kamera hanya bisa dalam radius '
                    . $lokasi['radius'] . ' m. Kalau kamu sudah di sekolah, nyalakan GPS (mode akurasi tinggi) lalu coba lagi.');
            }
            $posisi = ['lat' => round((float) $v['lat'], 7), 'lng' => round((float) $v['lng'], 7), 'akurasi' => (int) round($akurasi), 'jarak' => (int) round($jarak)];
        }

        $path = $this->simpanFoto($request->input('foto'), $siswa);
        $menit = $status === 'Terlambat' ? Pengaturan::menitTelat($sekarang) : null;
        $batasAlpa = Pengaturan::jamBatasAlpa();

        $keterangan = match ($status) {
            'Terlambat' => "Terlambat $menit menit",
            'Alpa' => "Absen setelah jam $batasAlpa",
            default => null,
        };
        $pesan = match ($status) {
            'Terlambat' => "Foto terkirim. Kamu terlambat $menit menit. Menunggu validasi guru piket.",
            'Alpa' => "Kamu absen setelah jam $batasAlpa, jadi akan dicatat Alpa. Menunggu validasi guru piket.",
            default => 'Foto terkirim. Menunggu validasi guru piket.',
        };

        return $this->simpan($siswa, [
            'status' => $status,
            'jam_masuk' => $sekarang->format('H:i:s'),
            'menit_telat' => $menit,
            'keterangan' => $keterangan,
            'metode' => 'kamera',
            'validasi' => 'menunggu',
            'foto' => $path,
        ] + $posisi, $pesan, $status === 'Alpa' ? 'error' : 'ok');
    }

    // Siswa ajukan izin/sakit + bukti foto/PDF -> menunggu validasi guru piket
    public function izin(Request $request)
    {
        $d = $request->validate([
            'status' => 'required|in:Izin,Sakit',
            'keterangan' => 'required|max:255',
            'bukti' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ], [
            'bukti.required' => 'Bukti wajib dilampirkan (foto surat dokter / surat izin).',
            'bukti.mimes' => 'Bukti harus berupa file JPG, PNG, atau PDF.',
            'bukti.max' => 'Ukuran bukti maksimal 5 MB.',
            'bukti.uploaded' => 'Bukti gagal diunggah. Ukuran file mungkin terlalu besar (maksimal 5 MB).',
        ]);
        $siswa = $this->siswa();

        if ($alasan = HariLibur::bukanHariSekolah(today())) {
            return back()->with('error', "Hari ini libur ($alasan), tidak perlu absen.");
        }

        if ($this->sudahAbsen($siswa)) {
            return back()->with('error', 'Kamu sudah absen hari ini.');
        }

        // Disimpan privat di storage (tidak bisa dibuka lewat URL langsung)
        $path = $request->file('bukti')->store('bukti-izin', 'local');

        return $this->simpan($siswa, [
            'status' => $d['status'],
            'keterangan' => $d['keterangan'],
            'metode' => 'izin',
            'validasi' => 'menunggu',
            'bukti' => $path,
        ], 'Pengajuan terkirim, menunggu validasi guru piket.');
    }

    // Siswa absen pulang biasa (sesudah jam pulang dibuka, sebelum batas akhir) -> langsung tercatat
    public function pulang(Request $request)
    {
        [$a, $salah] = $this->cekPulang($this->siswa());
        if ($salah) {
            return back()->with('error', $salah);
        }

        $sekarang = now();
        $tahap = Pengaturan::statusPulang($sekarang);
        if ($tahap === 'awal') {
            return back()->with('error', 'Belum waktunya pulang. Absen pulang dibuka jam ' . Pengaturan::jamPulangBuka()
                . '. Kalau harus pulang lebih awal, pakai tab Pulang awal dan lampirkan surat.');
        }
        if ($tahap === 'tutup') {
            return back()->with('error', 'Absen pulang sudah ditutup (batas jam ' . Pengaturan::jamPulangBatas() . '). Hubungi admin kalau kamu sudah pulang.');
        }

        // Batas lokasi sekolah (kalau diaktifkan admin): supaya absen pulang tidak ditekan dari rumah
        if ($pesan = $this->lokasiDitolak($request)) {
            return back()->with('error', $pesan);
        }

        $a->update([
            'jam_pulang' => $sekarang->format('H:i:s'),
            'status_pulang' => 'normal',
            'alasan_pulang' => null, 'keterangan_pulang' => null,
        ]);

        return back()->with('ok', 'Absen pulang tercatat jam ' . $sekarang->format('H:i') . '. Hati-hati di jalan!');
    }

    // Siswa pulang SEBELUM jam pulang dibuka: izin / sakit / dispensasi + surat. Status kehadiran tetap (Hadir/Terlambat).
    public function pulangAwal(Request $request)
    {
        $d = $request->validate([
            'alasan' => 'required|in:Izin,Sakit,Dispensasi',
            'keterangan' => 'required|max:255',
            'surat' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ], [
            'surat.required' => 'Surat izin pulang wajib dilampirkan (foto atau PDF).',
            'surat.mimes' => 'Surat harus berupa file JPG, PNG, atau PDF.',
            'surat.max' => 'Ukuran surat maksimal 5 MB.',
            'surat.uploaded' => 'Surat gagal diunggah. Ukuran file mungkin terlalu besar (maksimal 5 MB).',
        ]);

        [$a, $salah] = $this->cekPulang($this->siswa());
        if ($salah) {
            return back()->with('error', $salah);
        }

        $sekarang = now();
        $tahap = Pengaturan::statusPulang($sekarang);
        if ($tahap === 'tutup') {
            return back()->with('error', 'Absen pulang sudah ditutup (batas jam ' . Pengaturan::jamPulangBatas() . '). Hubungi admin kalau kamu sudah pulang.');
        }
        if ($tahap === 'normal') {
            return back()->with('error', 'Sudah lewat jam ' . Pengaturan::jamPulangBuka() . ', pulang awal tidak diperlukan lagi. Pakai tombol Absen pulang.');
        }

        // Disimpan privat di storage (tidak bisa dibuka lewat URL langsung)
        $path = $request->file('surat')->store('bukti-pulang', 'local');

        $a->update([
            'jam_pulang' => $sekarang->format('H:i:s'),
            'status_pulang' => 'awal',
            'alasan_pulang' => $d['alasan'],
            'keterangan_pulang' => $d['keterangan'],
            'bukti_pulang' => $path,
        ]);

        return back()->with('ok', 'Pulang awal tercatat jam ' . $sekarang->format('H:i') . ' (' . $d['alasan'] . '). Kehadiranmu hari ini tetap dihitung.');
    }

    // Tampilkan surat izin pulang awal. Hanya pemilik, admin, atau guru piket.
    public function suratPulang(Absensi $absensi)
    {
        return $this->kirimFile($absensi, $absensi->bukti_pulang, 'Surat izin pulang tidak ditemukan.');
    }

    // Tampilkan foto absen. Hanya pemilik, admin, atau guru piket.
    public function foto(Absensi $absensi)
    {
        return $this->kirimFile($absensi, $absensi->foto, 'Foto tidak ditemukan (mungkin sudah dihapus otomatis).');
    }

    // Tampilkan file bukti izin/sakit. Hanya pemilik, admin, atau guru piket.
    public function bukti(Absensi $absensi)
    {
        return $this->kirimFile($absensi, $absensi->bukti, 'Bukti tidak ditemukan.');
    }

    private function kirimFile(Absensi $absensi, ?string $path, string $pesanTidakAda)
    {
        $u = auth()->user();
        abort_unless($path && Storage::disk('local')->exists($path), 404, $pesanTidakAda);

        $absensi->loadMissing('siswa');
        $boleh = in_array($u->role, ['admin', 'piket'], true)
            || ($u->role === 'siswa' && $absensi->siswa->user_id === $u->id);
        abort_unless($boleh, 403, 'Kamu tidak punya akses ke file ini.');

        return Storage::disk('local')->response($path, null, ['X-Content-Type-Options' => 'nosniff']);
    }

    // Foto dikirim sebagai data URL JPEG (hasil canvas). Diperiksa ketat sebelum disimpan.
    private function simpanFoto(string $data, Siswa $siswa): string
    {
        $tolak = fn (string $m) => ValidationException::withMessages(['foto' => $m]);

        $awalan = 'data:image/jpeg;base64,';
        if (! str_starts_with($data, $awalan)) {
            throw $tolak('Foto tidak valid. Ambil foto langsung lewat kamera.');
        }

        $biner = base64_decode(substr($data, strlen($awalan)), true);
        if ($biner === false || $biner === '' || strlen($biner) > 2_000_000) {
            throw $tolak('Foto rusak atau terlalu besar (maksimal 2 MB). Ambil foto ulang.');
        }

        $info = @getimagesizefromstring($biner);
        if (! $info || $info[2] !== IMAGETYPE_JPEG || $info[0] < 160 || $info[1] < 120) {
            throw $tolak('File bukan foto JPEG yang valid. Ambil foto ulang.');
        }

        $path = 'foto-absen/' . today()->format('Y-m') . '/' . $siswa->id . '-' . now()->format('Ymd-His') . '.jpg';
        Storage::disk('local')->put($path, $biner);

        return $path;
    }

    // Absensi masuk hari ini yang boleh dilanjutkan dengan absen pulang. Hasil: [absensi, pesan_error]
    private function cekPulang(Siswa $siswa): array
    {
        if ($alasan = HariLibur::bukanHariSekolah(today())) {
            return [null, "Hari ini libur ($alasan), tidak perlu absen."];
        }

        $a = Absensi::where('siswa_id', $siswa->id)->whereDate('tanggal', today())->first();
        if (! $a || ! in_array($a->status, ['Hadir', 'Terlambat'], true) || $a->validasi === 'ditolak') {
            return [null, 'Absen pulang hanya untuk siswa yang sudah absen masuk (Hadir/Terlambat) hari ini.'];
        }
        if ($a->jam_pulang) {
            return [null, 'Kamu sudah absen pulang hari ini.'];
        }

        return [$a, null];
    }

    // Cek batas lokasi sekolah untuk absen pulang. Hasil: pesan error, atau null kalau lokasi diterima / batas lokasi tidak aktif.
    private function lokasiDitolak(Request $request): ?string
    {
        $lokasi = Pengaturan::lokasi();
        if (! $lokasi['aktif']) {
            return null;
        }

        $v = $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
            'akurasi' => 'nullable|numeric|min:0',
        ], [
            'lat.required' => 'Lokasi belum didapat. Nyalakan GPS dan izinkan lokasi di browser, lalu coba lagi.',
            'lng.required' => 'Lokasi belum didapat. Nyalakan GPS dan izinkan lokasi di browser, lalu coba lagi.',
        ]);
        $akurasi = (float) ($v['akurasi'] ?? 0);
        $jarak = Pengaturan::jarakMeter((float) $v['lat'], (float) $v['lng'], $lokasi['lat'], $lokasi['lng']);

        // Toleransi sama seperti absen masuk: jarak dikurangi akurasi GPS (maksimal 100 m)
        if ($jarak - min($akurasi, 100) > $lokasi['radius']) {
            return 'Kamu terdeteksi sekitar ' . round($jarak) . ' m dari sekolah. Absen pulang hanya bisa dalam radius '
                . $lokasi['radius'] . ' m. Kalau kamu masih di sekolah, nyalakan GPS (mode akurasi tinggi) lalu coba lagi.';
        }

        return null;
    }

    // Sudah absen hari ini? (yang ditolak guru piket boleh mengajukan ulang)
    private function sudahAbsen(Siswa $siswa): bool
    {
        return Absensi::where('siswa_id', $siswa->id)
            ->whereDate('tanggal', today())->where('validasi', '!=', 'ditolak')->exists();
    }

    private function simpan(Siswa $siswa, array $data, string $pesan, string $tipe = 'ok')
    {
        $kunci = ['siswa_id' => $siswa->id, 'tanggal' => today()->toDateString()];
        $lama = Absensi::where($kunci)->first(['foto', 'bukti', 'bukti_pulang']); // dari pengajuan yang ditolak

        Absensi::updateOrCreate($kunci, $data + [
            'jam_masuk' => null, 'menit_telat' => null, 'keterangan' => null, 'foto' => null, 'bukti' => null,
            'lat' => null, 'lng' => null, 'akurasi' => null, 'jarak' => null,
            'jam_pulang' => null, 'status_pulang' => null, 'alasan_pulang' => null, 'keterangan_pulang' => null, 'bukti_pulang' => null,
            'divalidasi_oleh' => null, 'divalidasi_at' => null, 'catatan_validasi' => null,
        ]);

        // File lama dari pengajuan yang ditolak tidak dipakai lagi
        foreach (['foto', 'bukti', 'bukti_pulang'] as $kolom) {
            if ($lama && $lama->$kolom && $lama->$kolom !== ($data[$kolom] ?? null)) {
                Storage::disk('local')->delete($lama->$kolom);
            }
        }

        return back()->with($tipe, $pesan);
    }
}
