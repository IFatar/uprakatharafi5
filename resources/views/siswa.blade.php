@extends('layout')
@section('judul', 'Data Siswa')
@section('isi')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h4 class="mb-0"><i class="bi bi-people"></i> Data siswa <span class="badge bg-secondary">{{ $siswa->count() }}</span></h4>
    <div class="d-flex gap-2">
        <a href="{{ route('siswa.import') }}" class="btn btn-outline-primary"><i class="bi bi-file-earmark-arrow-up"></i> Import CSV</a>
        <a href="{{ route('siswa.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah siswa</a>
    </div>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-sm-5 col-md-4"><input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama atau NIS"></div>
    <div class="col-sm-4 col-md-3">
        <select name="kelas_id" class="form-select" onchange="this.form.submit()">
            <option value="">Semua kelas</option>
            @foreach ($kelas as $k)<option value="{{ $k->id }}" @selected(request('kelas_id') == $k->id)>{{ $k->nama_kelas }}</option>@endforeach
        </select>
    </div>
    <div class="col-auto"><button class="btn btn-outline-primary">Cari</button></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Kelas</th><th>No</th><th>NIS</th><th>Nama</th><th>L/P</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            @forelse ($siswa as $s)
                <tr>
                    <td>{{ $s->kelas->nama_kelas }}</td><td>{{ $s->no_absen }}</td><td>{{ $s->nis }}</td><td>{{ $s->nama }}</td><td>{{ $s->jenis_kelamin }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('siswa.edit', $s) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                        <form method="POST" action="{{ route('siswa.destroy', $s) }}" class="d-inline" onsubmit="return confirm('Hapus {{ addslashes($s->nama) }}? Seluruh riwayat absennya ikut terhapus.')">@csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada siswa.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
