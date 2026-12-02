<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use Illuminate\Http\Request;

class PengaturanController extends Controller
{
    public function index()
    {
        return view('pengaturan', ['jam' => [
            'buka' => Pengaturan::jamBuka(),
            'terlambat' => Pengaturan::jamBatasTerlambat(),
            'alpa' => Pengaturan::jamBatasAlpa(),
            'pulang_buka' => Pengaturan::jamPulangBuka(),
            'pulang_batas' => Pengaturan::jamPulangBatas(),
        ], 'lokasi' => Pengaturan::lokasi()]);
    }

    public function update(Request $request)
    {
        $d = $request->validate(
            [
                'jam_buka' => ['required', 'date_format:H:i'],
                'jam_batas_terlambat' => ['required', 'date_format:H:i'],
                'jam_batas_alpa' => ['required', 'date_format:H:i'],
                'jam_pulang_buka' => ['required', 'date_format:H:i'],
                'jam_pulang_batas' => ['required', 'date_format:H:i'],
            ],
            ['*.required' => 'Semua jam wajib diisi.', '*.date_format' => 'Format jam tidak valid. Gunakan jam:menit, mis. 07:00.']
        );

        // Urutannya harus: absen dibuka < batas terlambat < batas alpa
        if (! ($d['jam_buka'] < $d['jam_batas_terlambat'] && $d['jam_batas_terlambat'] < $d['jam_batas_alpa'])) {
            return back()->withInput()->withErrors([
                'jam_batas_alpa' => 'Urutan jam harus: absen dibuka, lalu batas terlambat, lalu batas Alpa (masing-masing lebih akhir dari sebelumnya).',
            ]);
        }

        // Absen pulang: dibuka setelah batas terlambat, dan ditutup setelah dibuka
        if (! ($d['jam_batas_terlambat'] < $d['jam_pulang_buka'] && $d['jam_pulang_buka'] < $d['jam_pulang_batas'])) {
            return back()->withInput()->withErrors([
                'jam_pulang_batas' => 'Urutan jam pulang harus: batas terlambat, lalu jam pulang dibuka, lalu batas akhir absen pulang (masing-masing lebih akhir dari sebelumnya).',
            ]);
        }

        foreach (['jam_buka', 'jam_batas_terlambat', 'jam_batas_alpa', 'jam_pulang_buka', 'jam_pulang_batas'] as $kunci) {
            Pengaturan::simpan($kunci, $d[$kunci]);
        }

        return back()->with('ok', 'Pengaturan disimpan. Hadir s/d ' . $d['jam_batas_terlambat']
            . ', Terlambat s/d ' . $d['jam_batas_alpa'] . ', Alpa setelahnya. Absen pulang ' . $d['jam_pulang_buka'] . ' s/d ' . $d['jam_pulang_batas'] . '.');
    }

    // Batas lokasi sekolah: absen kamera hanya diterima di dalam radius ini
    public function lokasi(Request $request)
    {
        $aktif = $request->boolean('lokasi_aktif');

        $d = $request->validate([
            'lokasi_lat' => [$aktif ? 'required' : 'nullable', 'numeric', 'between:-90,90'],
            'lokasi_lng' => [$aktif ? 'required' : 'nullable', 'numeric', 'between:-180,180'],
            'lokasi_radius' => ['required', 'integer', 'between:30,2000'],
        ], [
            'lokasi_lat.required' => 'Isi titik lokasi sekolah (tekan "Pakai lokasi saya sekarang" saat kamu berada di sekolah).',
            'lokasi_lng.required' => 'Isi titik lokasi sekolah (tekan "Pakai lokasi saya sekarang" saat kamu berada di sekolah).',
            'lokasi_radius.between' => 'Radius harus antara 30 dan 2000 meter.',
        ]);

        if (isset($d['lokasi_lat'], $d['lokasi_lng'])) {
            Pengaturan::simpan('lokasi_lat', (string) $d['lokasi_lat']);
            Pengaturan::simpan('lokasi_lng', (string) $d['lokasi_lng']);
        }
        Pengaturan::simpan('lokasi_radius', (string) $d['lokasi_radius']);
        Pengaturan::simpan('lokasi_aktif', $aktif ? '1' : '0');

        return back()->with('ok', $aktif
            ? 'Batas lokasi aktif: siswa harus berada dalam radius ' . $d['lokasi_radius'] . ' m dari sekolah saat absen kamera.'
            : 'Batas lokasi dimatikan. Siswa bisa absen dari mana saja.');
    }
}
