@extends('layout')
@section('judul', 'Guru Piket')
@section('isi')
<h4 class="mb-3"><i class="bi bi-person-badge"></i> Akun guru piket</h4>
<p class="text-muted">Hanya guru piket yang bisa memvalidasi absensi siswa. Tambahkan akun untuk setiap guru yang bertugas piket.</p>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Nama</th><th>Username</th><th class="text-end">Aksi</th></tr></thead>
                    <tbody>
                    @forelse ($piket as $p)
                        <tr>
                            <td>{{ $p->name }}</td><td><code>{{ $p->username }}</code></td>
                            <td class="text-end text-nowrap">
                                <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modal-reset"
                                        data-aksi="{{ route('piket.reset', $p) }}" data-nama="{{ $p->name }}">Ganti password</button>
                                <form method="POST" action="{{ route('piket.destroy', $p) }}" class="d-inline" onsubmit="return confirm('Hapus akun {{ addslashes($p->name) }}?')">@csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-4">Belum ada guru piket. Tambahkan di samping.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card"><div class="card-header">Tambah guru piket</div><div class="card-body">
            <form method="POST" action="{{ route('piket.store') }}">
                @csrf
                <div class="mb-3"><label class="form-label">Nama</label><input type="text" name="name" value="{{ old('name') }}" maxlength="100" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Username</label><input type="text" name="username" value="{{ old('username') }}" maxlength="50" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Password (minimal 6 karakter)</label><input type="text" name="password" class="form-control" required minlength="6"></div>
                <button class="btn btn-primary">Tambah</button>
            </form>
        </div></div>
    </div>
</div>

<div class="modal fade" id="modal-reset" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered"><form method="POST" id="form-reset" class="modal-content">
        @csrf @method('PUT')
        <div class="modal-header"><h6 class="modal-title">Ganti password <span id="reset-nama"></span></h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body"><label class="form-label">Password baru</label><input type="text" name="password" class="form-control" required minlength="6"></div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div>
    </form></div>
</div>
@endsection

@push('skrip')
<script>
document.getElementById('modal-reset').addEventListener('show.bs.modal', function (ev) {
    document.getElementById('form-reset').action = ev.relatedTarget.dataset.aksi;
    document.getElementById('reset-nama').textContent = ev.relatedTarget.dataset.nama;
});
</script>
@endpush
