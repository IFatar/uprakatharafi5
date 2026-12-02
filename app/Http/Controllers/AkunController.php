<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

// Semua pengguna boleh mengganti password sendiri (bukan data siswa)
class AkunController extends Controller
{
    public function index()
    {
        return view('akun');
    }

    public function password(Request $request)
    {
        $d = $request->validate([
            'password_lama' => 'required',
            'password' => 'required|min:6|confirmed',
        ], ['password.confirmed' => 'Konfirmasi password baru tidak sama.']);

        if (! Hash::check($d['password_lama'], auth()->user()->password)) {
            return back()->withErrors(['password_lama' => 'Password lama salah.']);
        }

        auth()->user()->update(['password' => $d['password']]);

        return back()->with('ok', 'Password berhasil diganti.');
    }
}
