<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\HariLibur;
use App\Models\Kelas;
use App\Models\Pengaturan;
use App\Models\Siswa;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    private const STATUS = ['Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa'];

    // Tentukan rentang tanggal dari pilihan: minggu / bulan / semester
    private function periode(Request $request): array
    {
        $jenis = in_array($request->input('jenis'), ['minggu', 'bulan', 'semester'], true) ? $request->input('jenis') : 'minggu';

        $minggu = $request->input('minggu', today()->format('o-\WW'));
        if (! preg_match('/^\d{4}-W(0[1-9]|[1-4]\d|5[0-3])$/', (string) $minggu)) {
            $minggu = today()->format('o-\WW');
        }

        $bulan = $request->input('bulan', today()->format('Y-m'));
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $bulan)) {
            $bulan = today()->format('Y-m');
        }

        // Semester: "2026-1" = Ganjil tahun ajaran 2026/2027 (Jul-Des 2026); "2026-2" = Genap 2026/2027 (Jan-Jun 2027)
        $bawaan = today()->month >= 7 ? today()->year . '-1' : (today()->year - 1) . '-2';
        $semester = $request->input('semester', $bawaan);
        if (! preg_match('/^(20\d{2})-([12])$/', (string) $semester)) {
            $semester = $bawaan;
        }

        if ($jenis === 'minggu') {
            [$tahun, $no] = explode('-W', $minggu);
            $awal = Carbon::now()->setISODate((int) $tahun, (int) $no)->startOfWeek();
            $akhir = $awal->copy()->addDays(6)->startOfDay();
            $label = 'Minggu ' . $awal->translatedFormat('d M') . ' - ' . $akhir->translatedFormat('d M Y');
            $kunci = $minggu;
        } elseif ($jenis === 'bulan') {
            $awal = Carbon::createFromFormat('!Y-m-d', $bulan . '-01');
            $akhir = $awal->copy()->endOfMonth()->startOfDay();
            $label = 'Bulan ' . $awal->translatedFormat('F Y');
            $kunci = $bulan;
        } else {
            [$th, $sm] = array_map('intval', explode('-', $semester));
            $awal = $sm === 1 ? Carbon::create($th, 7, 1)->startOfDay() : Carbon::create($th + 1, 1, 1)->startOfDay();
            $akhir = $sm === 1 ? Carbon::create($th, 12, 31)->startOfDay() : Carbon::create($th + 1, 6, 30)->startOfDay();
            $label = 'Semester ' . ($sm === 1 ? 'Ganjil' : 'Genap') . ' ' . $th . '/' . ($th + 1);
            $kunci = $semester;
        }

        return compact('jenis', 'minggu', 'bulan', 'semester', 'awal', 'akhir', 'label', 'kunci');
    }

    private function rekap(Request $request): array
    {
        $p = $this->periode($request);
        $awal = $p['awal'];
        $akhir = $p['akhir'];

        $kelasList = Kelas::orderBy('nama_kelas')->get();
        $kelas = $kelasList->firstWhere('id', (int) $request->input('kelas_id')) ?? $kelasList->first();

        // Hari sekolah = Senin-Jumat yang bukan libur, sampai kemarin (hari ini baru dihitung setelah lewat batas Alpa)
        $batas = Pengaturan::lewatBatas() ? today() : today()->subDay();
        $akhirHitung = $akhir->lt($batas) ? $akhir->copy() : $batas->copy();
        $hariSekolah = $awal->lte($akhirHitung) ? HariLibur::hariSekolah($awal, $akhirHitung) : [];
        $jumlahHari = count($hariSekolah);
        $adaHari = array_flip($hariSekolah);

        $rows = collect();
        $total = array_fill_keys(self::STATUS, 0);
        $tren = [];

        if ($kelas) {
            $siswa = Siswa::where('kelas_id', $kelas->id)->orderBy('no_absen')->get();
            $abs = Absensi::whereIn('siswa_id', $siswa->pluck('id'))
                ->where('validasi', 'disetujui')
                ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
                ->get()
                ->filter(fn ($a) => isset($adaHari[$a->tanggal->toDateString()]));

            $per = $abs->groupBy('siswa_id');

            $rows = $siswa->map(function ($s) use ($per, $jumlahHari) {
                $a = $per->get($s->id, collect());
                $c = [];
                foreach (self::STATUS as $st) {
                    $c[$st] = $a->where('status', $st)->count();
                }
                $masuk = $c['Hadir'] + $c['Terlambat']; // Terlambat tetap dihitung masuk sekolah

                return [
                    's' => $s,
                    'c' => $c,
                    'kosong' => max(0, $jumlahHari - array_sum($c)), // belum divalidasi / belum tercatat
                    'persen' => $jumlahHari ? round($masuk / $jumlahHari * 100) : 0,
                ];
            });

            foreach (self::STATUS as $st) {
                $total[$st] = $rows->sum(fn ($r) => $r['c'][$st]);
            }

            $tren = $this->tren($abs, $hariSekolah, $siswa->count());
        }

        return $p + compact('kelasList', 'kelas', 'rows', 'total', 'tren', 'jumlahHari') + [
            'banding' => $this->banding($kelasList, $hariSekolah),
        ];
    }

    // Persen masuk (Hadir+Terlambat) per hari; kalau periode panjang dirata-rata per minggu
    private function tren($abs, array $hariSekolah, int $jumlahSiswa): array
    {
        if (! $hariSekolah || ! $jumlahSiswa) {
            return [];
        }

        $masukPerHari = $abs->whereIn('status', ['Hadir', 'Terlambat'])
            ->groupBy(fn ($a) => $a->tanggal->toDateString())->map->count();

        if (count($hariSekolah) <= 31) {
            return collect($hariSekolah)->map(fn ($tgl) => [
                'label' => Carbon::parse($tgl)->translatedFormat('d M'),
                'persen' => round(($masukPerHari[$tgl] ?? 0) / $jumlahSiswa * 100),
            ])->all();
        }

        return collect($hariSekolah)
            ->groupBy(fn ($tgl) => Carbon::parse($tgl)->startOfWeek()->toDateString())
            ->map(function ($hari, $mulai) use ($masukPerHari, $jumlahSiswa) {
                $masuk = $hari->sum(fn ($tgl) => $masukPerHari[$tgl] ?? 0);

                return [
                    'label' => Carbon::parse($mulai)->translatedFormat('d M'),
                    'persen' => round($masuk / ($jumlahSiswa * $hari->count()) * 100),
                ];
            })->values()->all();
    }

    // Perbandingan persen kehadiran antar kelas pada periode yang sama
    private function banding($kelasList, array $hariSekolah): array
    {
        if (! $hariSekolah) {
            return [];
        }

        $masuk = Absensi::query()
            ->join('siswa', 'siswa.id', '=', 'absensi_harian.siswa_id')
            ->where('absensi_harian.validasi', 'disetujui')
            ->whereIn('absensi_harian.status', ['Hadir', 'Terlambat'])
            ->whereIn('absensi_harian.tanggal', $hariSekolah)
            ->groupBy('siswa.kelas_id')
            ->selectRaw('siswa.kelas_id as kid, count(*) as n')
            ->pluck('n', 'kid');

        $jumlah = Siswa::selectRaw('kelas_id, count(*) as n')->groupBy('kelas_id')->pluck('n', 'kelas_id');

        return $kelasList->map(function ($k) use ($masuk, $jumlah, $hariSekolah) {
            $pembagi = ($jumlah[$k->id] ?? 0) * count($hariSekolah);

            return ['kelas' => $k->nama_kelas, 'persen' => $pembagi ? round(($masuk[$k->id] ?? 0) / $pembagi * 100) : 0];
        })->all();
    }

    public function index(Request $request)
    {
        return view('laporan', $this->rekap($request));
    }

    public function export(Request $request)
    {
        $d = $this->rekap($request);

        return response()->streamDownload(function () use ($d) {
            $o = fopen('php://output', 'w');
            fwrite($o, "\xEF\xBB\xBF");
            fputcsv($o, ['Kelas ' . ($d['kelas']->nama_kelas ?? '-'), $d['label'], $d['jumlahHari'] . ' hari sekolah'], ';');
            fputcsv($o, ['No', 'NIS', 'Nama', 'Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa', 'Belum tercatat', 'Kehadiran'], ';');
            foreach ($d['rows'] as $row) {
                fputcsv($o, array_merge(
                    [$row['s']->no_absen, $row['s']->nis, $row['s']->nama],
                    array_values($row['c']),
                    [$row['kosong'], $row['persen'] . '%']
                ), ';');
            }
            fclose($o);
        }, 'rekap-' . $d['jenis'] . '-' . $d['kunci'] . '-' . ($d['kelas']->nama_kelas ?? 'kelas') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
