@extends('layout')
@section('judul', $siswa ? 'Edit Siswa' : 'Tambah Siswa')
@section('isi')
<div class="row justify-content-center"><div class="col-md-6">
    <h4>{{ $siswa ? 'Edit siswa' : 'Tambah siswa' }}</h4>
    <div class="card"><div class="card-body">
        <form method="POST" action="{{ $siswa ? route('siswa.update', $siswa) : route('siswa.store') }}">
            @csrf
            @if ($siswa) @method('PUT') @endif
            <div class="mb-3">
                <label class="form-label">NIS (juga menjadi username)</label>
                <input type="text" name="nis" value="{{ old('nis', $siswa->nis ?? '') }}" maxlength="20" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Nama lengkap</label>
                <input type="text" name="nama" value="{{ old('nama', $siswa->nama ?? '') }}" maxlength="100" class="form-control" required>
            </div>
            <div class="row">
                <div class="col-8 mb-3">
                    <label class="form-label">Kelas</label>
                    <select name="kelas_id" class="form-select" required>
                        @foreach ($kelas as $k)<option value="{{ $k->id }}" @selected(old('kelas_id', $siswa->kelas_id ?? null) == $k->id)>{{ $k->nama_kelas }}</option>@endforeach
                    </select>
                </div>
                <div class="col-4 mb-3">
                    <label class="form-label">Jenis kelamin</label>
                    <select name="jenis_kelamin" class="form-select" required>
                        <option value="L" @selected(old('jenis_kelamin', $siswa->jenis_kelamin ?? '') === 'L')>L</option>
                        <option value="P" @selected(old('jenis_kelamin', $siswa->jenis_kelamin ?? '') === 'P')>P</option>
                    </select>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">{{ $siswa ? 'Password baru' : 'Password' }} <span class="text-muted">(opsional)</span></label>
                <input type="text" name="password" value="{{ old('password') }}" minlength="6" maxlength="50" autocomplete="off" class="form-control"
                       placeholder="{{ $siswa ? 'Kosongkan jika tidak ingin mengganti' : 'Kosongkan = sama dengan NIS' }}">
                <div class="form-text">Minimal 6 karakter. @unless ($siswa)Nomor absen dibuat otomatis (urut abjad).@endunless</div>
            </div>
            <button class="btn btn-primary">Simpan</button>
            <a href="{{ route('siswa.index') }}" class="btn btn-link">Batal</a>
        </form>
    </div></div>
</div></div>
@endsection
