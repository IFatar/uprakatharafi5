@extends('layout')
@section('judul', 'Akun Saya')
@section('isi')
<div class="row justify-content-center"><div class="col-md-6">
    <h4>Akun saya</h4>
    <p class="text-muted">{{ auth()->user()->name }} &middot; username <code>{{ auth()->user()->username }}</code></p>
    <div class="card"><div class="card-header">Ganti password</div><div class="card-body">
        <form method="POST" action="{{ route('akun.password') }}">
            @csrf @method('PUT')
            <div class="mb-3"><label class="form-label">Password lama</label><input type="password" name="password_lama" class="form-control" required></div>
            <div class="mb-3"><label class="form-label">Password baru (minimal 6 karakter)</label><input type="password" name="password" class="form-control" required minlength="6"></div>
            <div class="mb-3"><label class="form-label">Ulangi password baru</label><input type="password" name="password_confirmation" class="form-control" required></div>
            <button class="btn btn-primary">Simpan</button>
        </form>
    </div></div>
</div></div>
@endsection
