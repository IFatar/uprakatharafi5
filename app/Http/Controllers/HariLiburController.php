<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\HariLibur;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;

class HariLiburController extends Controller
{
    public function index(Request $request)
    {
        $tahun = (int) $request->input('tahun', today()->year);
        if ($tahun < 2020 || $tahun > 2100) {
            $tahun = today()->year;
        }

        $daftar = HariLibur::whereYear('tanggal', $tahun)->orderBy('tanggal')->get();

        return view('hari-libur', compact('daftar', 'tahun'));
    }

    // Tambah satu tanggal, atau rentang (mis. libur semester) sekaligus
    public function store(Request $request)
    {
        $d = $request->validate([
            'dari' => 'required|date_format:Y-m-d',
            'sampai' => 'nullable|date_format:Y-m-d|after_or_equal:dari',
            'keterangan' => 'required|max:100',
        ], [
            'sampai.after_or_equal' => 'Tanggal "sampai" tidak boleh sebelum tanggal "dari".',
            'keterangan.required' => 'Isi keterangan libur, mis. "Hari Natal" atau "Libur semester".',
        ]);

        $dari = Carbon::parse($d['dari']);
        $sampai = Carbon::parse($d['sampai'] ?? $d['dari']);

        if ($dari->diffInDays($sampai) > 120) {
            return back()->withInput()->withErrors(['sampai' => 'Rentang libur maksimal 120 hari sekali input.']);
        }

        $baru = [];
        foreach (CarbonPeriod::create($dari, $sampai) as $tgl) {
            if ($tgl->isWeekend()) {
                continue; // Sabtu/Minggu sudah otomatis dianggap libur
            }
            $h = HariLibur::firstOrCreate(['tanggal' => $tgl->toDateString()], ['keterangan' => $d['keterangan']]);
            if ($h->wasRecentlyCreated) {
                $baru[] = $tgl->toDateString();
            }
        }

        // Alpa otomatis yang terlanjur dibuat di tanggal ini dibersihkan (foto/izin siswa tidak disentuh)
        $dibersihkan = $baru ? Absensi::whereIn('tanggal', $baru)
            ->where('metode', 'otomatis')->where('status', 'Alpa')->whereNull('foto')->whereNull('bukti')->delete() : 0;

        $pesan = count($baru) . ' hari libur ditambahkan.';
        if (! $baru) {
            $pesan = 'Tidak ada tanggal baru (semua sudah terdaftar, atau jatuh di Sabtu/Minggu).';
        }
        if ($dibersihkan) {
            $pesan .= " $dibersihkan catatan Alpa otomatis di tanggal itu dihapus.";
        }

        return redirect()->route('libur.index', ['tahun' => $dari->year])->with('ok', $pesan);
    }

    public function destroy(HariLibur $libur)
    {
        $tgl = $libur->tanggal;
        $libur->delete();

        return redirect()->route('libur.index', ['tahun' => $tgl->year])
            ->with('ok', 'Libur ' . $tgl->translatedFormat('d M Y') . ' dihapus. Tanggal itu kembali menjadi hari sekolah.');
    }
}
