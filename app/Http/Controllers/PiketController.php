<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

// Admin mengelola akun guru piket (tambah, reset password, hapus)
class PiketController extends Controller
{
    public function index()
    {
        return view('piket', ['piket' => User::where('role', 'piket')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'name' => 'required|max:100',
            'username' => 'required|max:50|alpha_dash|unique:users,username',
            'password' => 'required|min:6',
        ]);

        User::create($d + ['role' => 'piket']);

        return back()->with('ok', 'Akun guru piket ditambahkan.');
    }

    public function reset(Request $request, User $piket)
    {
        abort_unless($piket->role === 'piket', 404);
        $d = $request->validate(['password' => 'required|min:6']);

        $piket->update(['password' => $d['password']]);

        return back()->with('ok', 'Password ' . $piket->name . ' diganti.');
    }

    public function destroy(User $piket)
    {
        abort_unless($piket->role === 'piket', 404);
        $piket->delete();

        return back()->with('ok', 'Akun guru piket dihapus.');
    }
}
