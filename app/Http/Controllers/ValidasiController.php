<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\HariLibur;
use App\Models\Kelas;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ValidasiController extends Controller
{
    private function belumAbsen(string $tanggal, $kelasId = null)
    {
        return Siswa::with('kelas')
            ->when($kelasId, fn ($q, $v) => $q->where('kelas_id', $v))
            ->whereDoesntHave('absensi', fn ($q) => $q->whereDate('tanggal', $tanggal))
            ->orderBy('kelas_id')->orderBy('no_absen')->get();
    }

    // ===== Halaman GURU PIKET: validasi foto absen & izin/sakit =====
    public function index(Request $request)
    {
        $request->validate([
            'tanggal' => 'nullable|date_format:Y-m-d',
            'kelas_id' => 'nullable|exists:kelas,id',
            'tampil' => 'nullable|in:semua,menunggu',
        ]);

        $tanggal = $request->input('tanggal', today()->toDateString());
        $kelasId = $request->input('kelas_id');
        $tampil = $request->input('tampil', 'semua');

        $daftar = Absensi::with('siswa.kelas', 'validator')->whereDate('tanggal', $tanggal)
            ->when($kelasId, fn ($q, $v) => $q->whereHas('siswa', fn ($s) => $s->where('kelas_id', $v)))
            ->when($tampil === 'menunggu', fn ($q) => $q->where('validasi', 'menunggu'))
            ->get()
            ->sortBy(fn ($a) => [$a->validasi === 'menunggu' ? 0 : 1, $a->siswa->kelas->nama_kelas, $a->siswa->no_absen])
            ->values();

        $menungguLain = Absensi::where('validasi', 'menunggu')->whereDate('tanggal', '!=', $tanggal)->count();
        $belum = $this->belumAbsen($tanggal, $kelasId);
        $kelasList = Kelas::orderBy('nama_kelas')->get();

        return view('validasi', compact('daftar', 'belum', 'kelasList', 'tanggal', 'kelasId', 'tampil', 'menungguLain'));
    }

    // Guru piket menyetujui / menolak satu absensi
    public function proses(Request $request, Absensi $absensi)
    {
        $d = $request->validate(
            ['aksi' => 'required|in:setujui,tolak', 'catatan' => 'required_if:aksi,tolak|nullable|max:255'],
            ['catatan.required_if' => 'Tulis alasan penolakan supaya siswa tahu apa yang harus diperbaiki.']
        );

        $absensi->update([
            'validasi' => $d['aksi'] === 'setujui' ? 'disetujui' : 'ditolak',
            'divalidasi_oleh' => auth()->id(),
            'divalidasi_at' => now(),
            'catatan_validasi' => $d['catatan'] ?? null,
        ]);

        return back()->with('ok', 'Absensi ' . ($d['aksi'] === 'setujui' ? 'disetujui.' : 'ditolak.'));
    }

    // Setujui sekaligus semua foto absen (bukan izin/sakit) yang masih menunggu pada tanggal/kelas terpilih
    public function setujuiSemua(Request $request)
    {
        $d = $request->validate(['tanggal' => 'required|date_format:Y-m-d', 'kelas_id' => 'nullable|exists:kelas,id']);

        $jumlah = Absensi::whereDate('tanggal', $d['tanggal'])
            ->where('validasi', 'menunggu')->where('metode', 'kamera')
            ->when(! empty($d['kelas_id']), fn ($q) => $q->whereHas('siswa', fn ($s) => $s->where('kelas_id', $d['kelas_id'])))
            ->update(['validasi' => 'disetujui', 'divalidasi_oleh' => auth()->id(), 'divalidasi_at' => now()]);

        return back()->with('ok', "$jumlah foto absen disetujui.");
    }

    // ===== Halaman ADMIN: Absensi Harian (lihat & ubah status per siswa) =====
    public function harian(Request $request)
    {
        $request->validate(['tanggal' => 'nullable|date_format:Y-m-d', 'kelas_id' => 'nullable|exists:kelas,id']);

        $tanggal = $request->input('tanggal', today()->toDateString());
        $kelasList = Kelas::orderBy('nama_kelas')->get();
        $kelasId = $request->input('kelas_id') ?: $kelasList->first()?->id;

        $siswa = Siswa::with(['absensi' => fn ($q) => $q->whereDate('tanggal', $tanggal)])
            ->where('kelas_id', $kelasId)->orderBy('no_absen')->get();

        return view('absensi', compact('siswa', 'kelasList', 'kelasId', 'tanggal'));
    }

    // Admin/piket membuat ATAU mengubah status absensi siswa (foto/bukti lama tetap disimpan sebagai arsip)
    public function manual(Request $request)
    {
        $d = $request->validate([
            'siswa_id' => 'required|exists:siswa,id',
            'tanggal' => 'required|date_format:Y-m-d',
            'status' => 'required|in:Hadir,Terlambat,Izin,Sakit,Alpa',
            'keterangan' => 'nullable|max:255',
        ]);

        Absensi::updateOrCreate(
            ['siswa_id' => $d['siswa_id'], 'tanggal' => $d['tanggal']],
            [
                'status' => $d['status'],
                'metode' => 'manual',
                'validasi' => 'disetujui',
                'divalidasi_oleh' => auth()->id(),
                'divalidasi_at' => now(),
                'keterangan' => ($d['keterangan'] ?? null) ?: 'Diubah oleh ' . auth()->user()->name,
            ]
        );

        return back()->with('ok', 'Absensi disimpan.');
    }

    // Admin mengubah data PULANG seorang siswa (jam, jenis, alasan, keterangan, ganti surat). Status Hadir/Terlambat tidak berubah.
    public function ubahPulang(Request $request)
    {
        $d = $request->validate([
            'siswa_id' => 'required|exists:siswa,id',
            'tanggal' => 'required|date_format:Y-m-d',
            'jenis' => 'required|in:kosong,normal,awal,tidak_absen',
            'jam_pulang' => 'nullable|date_format:H:i|required_if:jenis,normal|required_if:jenis,awal',
            'alasan_pulang' => 'nullable|in:Izin,Sakit,Dispensasi|required_if:jenis,awal',
            'keterangan_pulang' => 'nullable|max:255',
            'surat' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ], [
            'jam_pulang.required_if' => 'Isi jam pulang.',
            'alasan_pulang.required_if' => 'Pilih alasan pulang awal (Izin / Sakit / Dispensasi).',
            'surat.mimes' => 'Surat harus berupa file JPG, PNG, atau PDF.',
            'surat.max' => 'Ukuran surat maksimal 5 MB.',
        ]);

        $a = Absensi::where('siswa_id', $d['siswa_id'])->whereDate('tanggal', $d['tanggal'])->first();
        if (! $a || ! in_array($a->status, ['Hadir', 'Terlambat'], true)) {
            return back()->with('error', 'Siswa ini tidak tercatat Hadir/Terlambat pada tanggal itu, jadi tidak ada data pulang yang bisa diubah.');
        }

        $jenis = $d['jenis'];
        $data = [
            'jam_pulang' => in_array($jenis, ['normal', 'awal'], true) ? $d['jam_pulang'] . ':00' : null,
            'status_pulang' => $jenis === 'kosong' ? null : $jenis,
            'alasan_pulang' => $jenis === 'awal' ? $d['alasan_pulang'] : null,
            'keterangan_pulang' => $jenis === 'kosong' ? null : (($d['keterangan_pulang'] ?? null) ?: 'Diubah oleh ' . auth()->user()->name),
        ];

        // Surat baru mengganti surat lama (surat lama dihapus). Tanpa upload, surat lama tetap disimpan sebagai arsip.
        if ($request->hasFile('surat')) {
            $data['bukti_pulang'] = $request->file('surat')->store('bukti-pulang', 'local');
            if ($a->bukti_pulang) {
                Storage::disk('local')->delete($a->bukti_pulang);
            }
        }

        $a->update($data);

        return back()->with('ok', 'Data pulang disimpan.');
    }

    // Tandai semua siswa yang belum absen pada tanggal itu sebagai Alpa
    public function alpa(Request $request)
    {
        $d = $request->validate(['tanggal' => 'required|date_format:Y-m-d|before_or_equal:today']);

        if ($alasan = HariLibur::bukanHariSekolah($d['tanggal'])) {
            return back()->with('error', "Tanggal itu libur ($alasan), jadi tidak ada yang ditandai Alpa. Hapus dari menu Hari Libur kalau ternyata hari sekolah.");
        }

        foreach ($this->belumAbsen($d['tanggal']) as $s) {
            Absensi::firstOrCreate(
                ['siswa_id' => $s->id, 'tanggal' => $d['tanggal']],
                [
                    'status' => 'Alpa',
                    'metode' => 'manual',
                    'keterangan' => 'Tidak hadir tanpa keterangan',
                    'validasi' => 'disetujui',
                    'divalidasi_oleh' => auth()->id(),
                    'divalidasi_at' => now(),
                ]
            );
        }

        return back()->with('ok', 'Siswa yang belum absen ditandai Alpa.');
    }
}
