<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SiswaImportController extends Controller
{
    public function form()
    {
        return view('siswa-import', ['kelas' => Kelas::orderBy('nama_kelas')->get()]);
    }

    // Contoh file CSV yang bisa dibuka di Excel
    public function template()
    {
        return response()->streamDownload(function () {
            $o = fopen('php://output', 'w');
            fwrite($o, "\xEF\xBB\xBF");
            fputcsv($o, ['nis', 'nama', 'kelas', 'jenis_kelamin'], ';');
            fputcsv($o, ['242510201', 'CONTOH SISWA SATU', Kelas::orderBy('nama_kelas')->value('nama_kelas') ?? 'RPL', 'L'], ';');
            fputcsv($o, ['242510202', 'CONTOH SISWA DUA', Kelas::orderBy('nama_kelas')->value('nama_kelas') ?? 'RPL', 'P'], ';');
            fclose($o);
        }, 'template-import-siswa.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function proses(Request $request)
    {
        $request->validate(
            ['berkas' => 'required|file|mimes:csv,txt|max:2048'],
            [
                'berkas.required' => 'Pilih file CSV dulu.',
                'berkas.mimes' => 'File harus berformat CSV. Di Excel: File > Save As > CSV.',
                'berkas.max' => 'Ukuran file maksimal 2 MB.',
            ]
        );

        set_time_limit(0); // membuat banyak akun (hash password) bisa memakan beberapa detik

        $baris = $this->bacaCsv($request->file('berkas')->getRealPath());
        if (! $baris) {
            return back()->withErrors(['berkas' => 'File kosong atau tidak bisa dibaca.']);
        }

        $header = array_map(fn ($h) => $this->kunciKolom($h), array_shift($baris));
        foreach (['nis', 'nama', 'kelas', 'jk'] as $wajib) {
            if (! in_array($wajib, $header, true)) {
                return back()->withErrors(['berkas' => "Kolom \"$wajib\" tidak ditemukan. Baris pertama harus: nis, nama, kelas, jenis_kelamin (pakai template)."]);
            }
        }

        $kelasMap = Kelas::all()->mapWithKeys(fn ($k) => [mb_strtolower(trim($k->nama_kelas)) => $k->id]);
        $nisAda = array_flip(array_merge(
            Siswa::pluck('nis')->map(fn ($v) => (string) $v)->all(),
            User::pluck('username')->map(fn ($v) => (string) $v)->all()
        ));

        $valid = [];
        $dilewati = 0;
        $galat = [];
        $nisDiFile = [];

        foreach ($baris as $i => $r) {
            $no = $i + 2; // nomor baris di file (baris 1 = header)
            $r = array_pad($r, count($header), '');
            $row = array_combine($header, array_slice($r, 0, count($header)));

            $nis = trim((string) ($row['nis'] ?? ''));
            $nama = preg_replace('/\s+/', ' ', trim((string) ($row['nama'] ?? '')));
            $kelasNama = mb_strtolower(trim((string) ($row['kelas'] ?? '')));
            $jk = $this->normalJk((string) ($row['jk'] ?? ''));

            if ($nis === '' && $nama === '') {
                continue; // baris kosong
            }
            if ($nis === '' || ! preg_match('/^[A-Za-z0-9._-]{1,20}$/', $nis)) {
                $galat[] = "Baris $no: NIS \"$nis\" kosong/tidak valid" . (stripos($nis, 'E+') !== false ? ' (Excel mengubahnya jadi notasi ilmiah, format kolom NIS sebagai Text)' : '') . '.';
                continue;
            }
            if ($nama === '' || mb_strlen($nama) > 100) {
                $galat[] = "Baris $no: nama kosong atau lebih dari 100 huruf.";
                continue;
            }
            if (! isset($kelasMap[$kelasNama])) {
                $galat[] = "Baris $no: kelas \"{$row['kelas']}\" tidak ada. Tambahkan kelasnya dulu atau perbaiki penulisannya.";
                continue;
            }
            if ($jk === null) {
                $galat[] = "Baris $no: jenis kelamin harus L atau P (atau Laki-laki / Perempuan).";
                continue;
            }
            if (isset($nisAda[$nis]) || isset($nisDiFile[$nis])) {
                $dilewati++; // NIS sudah terdaftar / dobel di file: dilewati supaya aman diunggah ulang
                continue;
            }

            $nisDiFile[$nis] = true;
            $valid[] = ['nis' => $nis, 'nama' => $nama, 'kelas_id' => $kelasMap[$kelasNama], 'jenis_kelamin' => $jk];
        }

        if ($galat) {
            $tampil = array_slice($galat, 0, 30);
            if (count($galat) > 30) {
                $tampil[] = '... dan ' . (count($galat) - 30) . ' kesalahan lain.';
            }
            array_unshift($tampil, 'Tidak ada siswa yang diimpor karena ada kesalahan di file. Perbaiki lalu unggah ulang:');

            return back()->withErrors(['berkas' => $tampil]);
        }

        DB::transaction(function () use ($valid) {
            foreach ($valid as $d) {
                $user = User::create(['name' => $d['nama'], 'username' => $d['nis'], 'password' => $d['nis'], 'role' => 'siswa']);
                Siswa::create($d + ['user_id' => $user->id, 'no_absen' => 0]);
            }
        });

        foreach (array_unique(array_column($valid, 'kelas_id')) as $kelasId) {
            Siswa::urutkan($kelasId); // nomor absen urut abjad
        }

        return redirect()->route('siswa.index')->with('ok',
            count($valid) . ' siswa berhasil diimpor' . ($dilewati ? ", $dilewati dilewati karena NIS sudah ada" : '')
            . '. Login: username dan password awal = NIS.');
    }

    // Baca CSV; pemisah (; , atau tab) dideteksi otomatis, BOM dibuang
    private function bacaCsv(string $path): array
    {
        $isi = file_get_contents($path);
        if ($isi === false || trim($isi) === '') {
            return [];
        }
        $isi = preg_replace('/^\xEF\xBB\xBF/', '', $isi);
        if (! mb_check_encoding($isi, 'UTF-8')) {
            $isi = mb_convert_encoding($isi, 'UTF-8', 'Windows-1252'); // CSV lama dari Excel
        }

        $barisPertama = strtok($isi, "\r\n");
        $pemisah = collect([';' => substr_count($barisPertama, ';'), ',' => substr_count($barisPertama, ','), "\t" => substr_count($barisPertama, "\t")])
            ->sortDesc()->keys()->first();

        $f = fopen('php://temp', 'r+');
        fwrite($f, $isi);
        rewind($f);

        $hasil = [];
        while (($r = fgetcsv($f, 0, $pemisah)) !== false) {
            if ($r === [null] || ! array_filter($r, fn ($v) => trim((string) $v) !== '')) {
                continue;
            }
            $hasil[] = array_map(fn ($v) => trim((string) $v), $r);
        }
        fclose($f);

        return $hasil;
    }

    private function kunciKolom(string $h): string
    {
        $h = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '_', $h), '_'));

        return match ($h) {
            'nis', 'nisn', 'no_induk' => 'nis',
            'nama', 'nama_siswa', 'nama_lengkap' => 'nama',
            'kelas', 'jurusan', 'nama_kelas' => 'kelas',
            'jk', 'l_p', 'jenis_kelamin', 'gender' => 'jk',
            default => $h,
        };
    }

    private function normalJk(string $v): ?string
    {
        $v = strtolower(trim($v));

        return match (true) {
            in_array($v, ['l', 'lk', 'laki-laki', 'laki laki', 'pria', 'male'], true) => 'L',
            in_array($v, ['p', 'pr', 'perempuan', 'wanita', 'female'], true) => 'P',
            default => null,
        };
    }
}
