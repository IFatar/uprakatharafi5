<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SiswaController extends Controller
{
    public function index(Request $request)
    {
        $siswa = Siswa::with('kelas')
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w->where('nama', 'like', "%$v%")->orWhere('nis', 'like', "%$v%")))
            ->when($request->kelas_id, fn ($q, $v) => $q->where('kelas_id', $v))
            ->orderBy('kelas_id')->orderBy('no_absen')->get();

        return view('siswa', ['siswa' => $siswa, 'kelas' => Kelas::orderBy('nama_kelas')->get()]);
    }

    public function create()
    {
        return view('siswa-form', ['siswa' => null, 'kelas' => Kelas::orderBy('nama_kelas')->get()]);
    }

    private function rules(Request $request, ?Siswa $siswa = null): array
    {
        return [
            'nis' => ['required', 'max:20',
                Rule::unique('siswa', 'nis')->ignore($siswa?->id),
                Rule::unique('users', 'username')->ignore($siswa?->user_id)],
            'nama' => 'required|max:100',
            'kelas_id' => 'required|exists:kelas,id',
            'jenis_kelamin' => 'required|in:L,P',
            'password' => 'nullable|min:6|max:50', // opsional
        ];
    }

    public function store(Request $request)
    {
        $d = $request->validate($this->rules($request));
        $pw = $d['password'] ?? null; // kosong = password awal sama dengan NIS
        unset($d['password']);

        DB::transaction(function () use ($d, $pw) {
            $user = User::create(['name' => $d['nama'], 'username' => $d['nis'], 'password' => $pw ?: $d['nis'], 'role' => 'siswa']);
            Siswa::create($d + ['user_id' => $user->id, 'no_absen' => 0]);
        });
        Siswa::urutkan($d['kelas_id']); // nomor absen dibuat otomatis

        return redirect()->route('siswa.index')->with('ok', 'Siswa ditambahkan. Login: username = NIS, password ' . ($pw ? 'sesuai yang kamu isi.' : 'awal = NIS.'));
    }

    public function edit(Siswa $siswa)
    {
        return view('siswa-form', ['siswa' => $siswa, 'kelas' => Kelas::orderBy('nama_kelas')->get()]);
    }

    public function update(Request $request, Siswa $siswa)
    {
        $d = $request->validate($this->rules($request, $siswa));

        $pw = $d['password'] ?? null; // kosong = password tidak diubah
        unset($d['password']);

        $kelasLama = $siswa->kelas_id;
        DB::transaction(function () use ($d, $siswa, $pw) {
            $siswa->update($d);
            $siswa->user->update(['name' => $d['nama'], 'username' => $d['nis']] + ($pw ? ['password' => $pw] : []));
        });
        Siswa::urutkan($kelasLama);       // rapikan nomor kelas lama (jika siswa pindah kelas / ganti nama)
        Siswa::urutkan($d['kelas_id']);   // dan kelas barunya

        return redirect()->route('siswa.index')->with('ok', 'Data siswa diperbarui.' . ($pw ? ' Password diganti.' : ''));
    }

    public function destroy(Siswa $siswa)
    {
        $kelasId = $siswa->kelas_id;
        // Hapus file foto & bukti siswa ini dari penyimpanan (barisnya ikut terhapus lewat cascade)
        $siswa->absensi()->get(['foto', 'bukti'])->each(function ($a) {
            foreach ([$a->foto, $a->bukti] as $f) {
                if ($f) {
                    \Illuminate\Support\Facades\Storage::disk('local')->delete($f);
                }
            }
        });
        $siswa->user()->delete(); // siswa dan absensinya ikut terhapus (cascade)
        Siswa::urutkan($kelasId); // nomor di kelas itu digeser supaya tidak bolong

        return redirect()->route('siswa.index')->with('ok', 'Siswa dihapus.');
    }
}
