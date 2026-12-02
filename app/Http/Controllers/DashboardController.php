<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\HariLibur;
use App\Models\Kelas;
use App\Models\Pengaturan;

class DashboardController extends Controller
{
    public function index()
    {
        if (auth()->user()->role === 'siswa') {
            return redirect()->route('absen');
        }

        $today = today()->toDateString();
        $kelas = Kelas::withCount('siswa')->orderBy('nama_kelas')->get();
        $totalSiswa = $kelas->sum('siswa_count');

        $abs = Absensi::with('siswa')->whereDate('tanggal', $today)->get();
        $ok = $abs->where('validasi', 'disetujui');

        $ringkas = [
            'Hadir' => $ok->where('status', 'Hadir')->count(),
            'Terlambat' => $ok->where('status', 'Terlambat')->count(),
            'Izin / Sakit' => $ok->whereIn('status', ['Izin', 'Sakit'])->count(),
            'Alpa' => $ok->where('status', 'Alpa')->count(),
        ];
        $menunggu = $abs->where('validasi', 'menunggu')->count();
        $menungguSemua = Absensi::where('validasi', 'menunggu')->count(); // semua tanggal
        $libur = HariLibur::bukanHariSekolah($today);
        $belum = $libur ? 0 : max(0, $totalSiswa - $abs->count());

        // Persen kehadiran = (Hadir + Terlambat) dari seluruh siswa kelas
        $perKelas = $kelas->map(function ($k) use ($ok) {
            $masuk = $ok->filter(fn ($a) => $a->siswa->kelas_id == $k->id && in_array($a->status, ['Hadir', 'Terlambat']))->count();

            return [
                'kelas' => $k,
                'hadir' => $masuk,
                'persen' => $k->siswa_count ? round($masuk / $k->siswa_count * 100) : 0,
            ];
        });

        // Absen pulang hari ini (hanya yang dihitung hadir)
        $hadirHariIni = $abs->whereIn('status', ['Hadir', 'Terlambat'])->where('validasi', '!=', 'ditolak');
        $pulang = [
            'normal' => $hadirHariIni->where('status_pulang', 'normal')->count(),
            'awal' => $hadirHariIni->where('status_pulang', 'awal')->count(),
            'tidak' => $hadirHariIni->where('status_pulang', 'tidak_absen')->count(),
            'belum' => $hadirHariIni->whereNull('status_pulang')->count(),
        ];

        $jam = [
            'buka' => Pengaturan::jamBuka(),
            'terlambat' => Pengaturan::jamBatasTerlambat(),
            'alpa' => Pengaturan::jamBatasAlpa(),
            'pulang_buka' => Pengaturan::jamPulangBuka(),
            'pulang_batas' => Pengaturan::jamPulangBatas(),
        ];

        return view('dashboard', compact('ringkas', 'menunggu', 'menungguSemua', 'belum', 'totalSiswa', 'perKelas', 'today', 'jam', 'libur', 'pulang'));
    }
}
