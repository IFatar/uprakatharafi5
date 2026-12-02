@extends('layout')
@section('judul', 'Hari Libur')
@section('isi')
<div class="row g-4">
    <div class="col-lg-5">
        <h4><i class="bi bi-calendar-x"></i> Kalender hari libur</h4>
        <p class="text-muted small">Sabtu dan Minggu otomatis libur. Isi di sini libur nasional, cuti bersama, dan libur sekolah supaya siswa tidak ditandai Alpa dan laporan tidak salah hitung.</p>
        <div class="card"><div class="card-body">
            <form method="POST" action="{{ route('libur.store') }}">
                @csrf
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label">Dari tanggal</label>
                        <input type="date" name="dari" value="{{ old('dari') }}" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label">Sampai <span class="text-muted">(opsional)</span></label>
                        <input type="date" name="sampai" value="{{ old('sampai') }}" class="form-control">
                    </div>
                </div>
                <div class="mt-2">
                    <label class="form-label">Keterangan</label>
                    <input type="text" name="keterangan" value="{{ old('keterangan') }}" class="form-control" maxlength="100" placeholder="mis. Hari Natal / Libur semester" required>
                </div>
                <div class="form-text">Kosongkan "sampai" untuk satu hari. Isi untuk libur beberapa hari (Sabtu/Minggu dilewati otomatis).</div>
                <button class="btn btn-primary mt-3"><i class="bi bi-plus-lg"></i> Tambah libur</button>
            </form>
        </div></div>
        <div class="alert alert-warning small mt-3 mb-0">
            Kalau ada hari libur yang <strong>belum diisi</strong>, sistem menganggapnya hari sekolah dan siswa yang tidak absen akan otomatis Alpa. Isi libur sebelum harinya tiba.
        </div>
    </div>

    <div class="col-lg-7">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="mb-0">Libur tahun {{ $tahun }} <span class="badge bg-secondary">{{ $daftar->count() }}</span></h5>
            <form method="GET" class="d-flex gap-1">
                <a href="{{ route('libur.index', ['tahun' => $tahun - 1]) }}" class="btn btn-sm btn-outline-secondary">&laquo;</a>
                <input type="number" name="tahun" value="{{ $tahun }}" class="form-control form-control-sm" style="width: 90px" min="2020" max="2100" onchange="this.form.submit()">
                <a href="{{ route('libur.index', ['tahun' => $tahun + 1]) }}" class="btn btn-sm btn-outline-secondary">&raquo;</a>
            </form>
        </div>
        <div class="card">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Tanggal</th><th>Hari</th><th>Keterangan</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($daftar as $h)
                        <tr>
                            <td>{{ $h->tanggal->translatedFormat('d M Y') }}</td>
                            <td>{{ $h->tanggal->translatedFormat('l') }}</td>
                            <td>{{ $h->keterangan }}</td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('libur.destroy', $h) }}" onsubmit="return confirm('Hapus libur {{ $h->tanggal->translatedFormat('d M Y') }}?')">@csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">Belum ada hari libur di tahun {{ $tahun }}.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
