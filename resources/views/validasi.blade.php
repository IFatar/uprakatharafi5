@extends('layout')
@section('judul', 'Validasi')
@section('isi')
@php
    $menungguKamera = $daftar->where('validasi', 'menunggu')->where('metode', 'kamera')->count();
@endphp
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h4 class="mb-0"><i class="bi bi-patch-check"></i> Validasi absensi</h4>
    <span class="text-muted">{{ \Carbon\Carbon::parse($tanggal)->translatedFormat('l, d F Y') }}</span>
</div>

@if ($menungguLain > 0)
    <div class="alert alert-warning py-2">Ada <strong>{{ $menungguLain }}</strong> absensi di tanggal lain yang masih menunggu validasi. Ganti tanggal di bawah untuk memeriksanya.</div>
@endif

<form method="GET" class="row g-2 mb-3">
    <div class="col-sm-4 col-md-3"><input type="date" name="tanggal" value="{{ $tanggal }}" class="form-control" onchange="this.form.submit()"></div>
    <div class="col-sm-4 col-md-3">
        <select name="kelas_id" class="form-select" onchange="this.form.submit()">
            <option value="">Semua kelas</option>
            @foreach ($kelasList as $k)<option value="{{ $k->id }}" @selected($kelasId == $k->id)>{{ $k->nama_kelas }}</option>@endforeach
        </select>
    </div>
    <div class="col-sm-4 col-md-3">
        <select name="tampil" class="form-select" onchange="this.form.submit()">
            <option value="semua" @selected($tampil === 'semua')>Tampilkan semua</option>
            <option value="menunggu" @selected($tampil === 'menunggu')>Hanya yang menunggu</option>
        </select>
    </div>
</form>

@if ($menungguKamera > 0)
    <form method="POST" action="{{ route('validasi.semua') }}" class="mb-3"
          onsubmit="return confirm('Setujui {{ $menungguKamera }} foto absen yang menunggu? Pastikan sudah kamu periksa. Izin/Sakit tidak ikut disetujui.')">
        @csrf
        <input type="hidden" name="tanggal" value="{{ $tanggal }}">
        <input type="hidden" name="kelas_id" value="{{ $kelasId }}">
        <button class="btn btn-success btn-sm"><i class="bi bi-check2-all"></i> Setujui semua foto yang menunggu ({{ $menungguKamera }})</button>
        <span class="text-muted small ms-2">Periksa foto dulu, tolak yang bermasalah, lalu setujui sisanya.</span>
    </form>
@endif

<div class="alert alert-light border small">
    <strong>Cek sebelum menyetujui:</strong> (1) wajah jelas dan sesuai siswa, (2) latar belakang terlihat lingkungan sekolah, (3) waktu di stempel foto cocok dengan kolom Jam, (4) jarak lokasi wajar. Foto dari rumah, fotokopi/foto layar, atau orang lain: Tolak.
</div>

<div class="card mb-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Foto</th><th>Siswa</th><th>Status</th><th>Jam</th><th>Validasi</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            @forelse ($daftar as $a)
                <tr>
                    <td>
                        @if ($a->foto)
                            <img src="{{ route('foto', $a) }}" loading="lazy" alt="Foto {{ $a->siswa->nama }}" class="foto-thumb"
                                 data-bs-toggle="modal" data-bs-target="#modal-foto" data-src="{{ route('foto', $a) }}" data-judul="{{ $a->siswa->nama }}">
                        @elseif ($a->bukti)
                            <a href="{{ route('bukti', $a) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-paperclip"></i> Bukti</a>
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </td>
                    <td>
                        <strong>{{ $a->siswa->nama }}</strong>
                        <div class="small text-muted">{{ $a->siswa->kelas->nama_kelas }} &middot; No. {{ $a->siswa->no_absen }} &middot; NIS {{ $a->siswa->nis }}</div>
                        @if ($a->lat !== null)
                            <div class="small"><i class="bi bi-geo-alt"></i> <a href="https://www.google.com/maps?q={{ $a->lat }},{{ $a->lng }}" target="_blank" rel="noopener">{{ $a->jarak }} m dari sekolah</a> <span class="text-muted">(GPS &plusmn;{{ $a->akurasi }} m)</span></div>
                        @endif
                    </td>
                    <td>
                        <span class="badge bg-{{ $a->warna }} {{ $a->status === 'Terlambat' ? 'text-dark' : '' }}">{{ $a->status }}</span>
                        @if ($a->keterangan)<div class="small text-muted">{{ $a->keterangan }}</div>@endif
                        @if ($a->foto && $a->bukti)<a href="{{ route('bukti', $a) }}" target="_blank" class="small">bukti</a>@endif
                        @if ($a->status_pulang && in_array($a->status, ['Hadir', 'Terlambat'], true))
                            <div class="small">
                                <span class="badge bg-{{ $a->warna_pulang }}">{{ $a->teks_pulang }}</span>
                                @if ($a->bukti_pulang)<a href="{{ route('surat.pulang', $a) }}" target="_blank">surat</a>@endif
                            </div>
                            @if ($a->status_pulang === 'awal' && $a->keterangan_pulang)<div class="small text-muted">{{ $a->keterangan_pulang }}</div>@endif
                        @endif
                        @if ($a->bukti && $a->foto === null && $a->metode === 'izin')<div class="small"><a href="{{ route('bukti', $a) }}" target="_blank">lihat bukti</a></div>@endif
                    </td>
                    <td>{{ $a->jam_masuk ? substr($a->jam_masuk, 0, 5) : '-' }}</td>
                    <td>
                        <span class="badge bg-{{ $a->warna_validasi }}">{{ $a->teks_validasi }}</span>
                        @if ($a->validator)<div class="small text-muted">{{ $a->validator->name }}</div>@endif
                        @if ($a->validasi === 'ditolak' && $a->catatan_validasi)<div class="small text-danger">{{ $a->catatan_validasi }}</div>@endif
                    </td>
                    <td class="text-end text-nowrap">
                        @if ($a->validasi !== 'disetujui')
                            <form method="POST" action="{{ route('validasi.proses', $a) }}" class="d-inline">@csrf
                                <input type="hidden" name="aksi" value="setujui">
                                <button class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i> Setujui</button>
                            </form>
                        @endif
                        @if ($a->validasi !== 'ditolak')
                            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modal-tolak"
                                    data-aksi="{{ route('validasi.proses', $a) }}" data-nama="{{ $a->siswa->nama }}"><i class="bi bi-x-lg"></i> Tolak</button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada data untuk filter ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- ===== Siswa yang belum absen ===== --}}
<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <a class="text-decoration-none fw-semibold" data-bs-toggle="collapse" href="#belum-absen">Belum absen ({{ $belum->count() }}) <i class="bi bi-chevron-down"></i></a>
        @if ($belum->count() > 0 && $tanggal <= today()->toDateString())
            <form method="POST" action="{{ route('absensi.alpa') }}" onsubmit="return confirm('Tandai {{ $belum->count() }} siswa yang belum absen sebagai Alpa?')">@csrf
                <input type="hidden" name="tanggal" value="{{ $tanggal }}">
                <button class="btn btn-sm btn-outline-danger">Tandai semua Alpa</button>
            </form>
        @endif
    </div>
    <div id="belum-absen" class="collapse">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Kelas</th><th>No</th><th>Nama</th><th class="text-end">Catat manual (mis. kamera rusak)</th></tr></thead>
                <tbody>
                @forelse ($belum as $s)
                    <tr>
                        <td>{{ $s->kelas->nama_kelas }}</td><td>{{ $s->no_absen }}</td><td>{{ $s->nama }}</td>
                        <td class="text-end">
                            <form method="POST" action="{{ route('absensi.manual') }}" class="d-inline-flex gap-1">@csrf
                                <input type="hidden" name="siswa_id" value="{{ $s->id }}">
                                <input type="hidden" name="tanggal" value="{{ $tanggal }}">
                                <select name="status" class="form-select form-select-sm w-auto">
                                    @foreach (['Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa'] as $st)<option>{{ $st }}</option>@endforeach
                                </select>
                                <button class="btn btn-sm btn-primary">Simpan</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-3">Semua siswa sudah punya catatan absen.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal foto --}}
<div class="modal fade" id="modal-foto" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content">
        <div class="modal-header"><h6 class="modal-title" id="foto-judul"></h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body text-center"><img id="foto-besar" class="img-fluid rounded" alt="Foto absen"></div>
    </div></div>
</div>

{{-- Modal tolak --}}
<div class="modal fade" id="modal-tolak" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered"><form method="POST" id="form-tolak" class="modal-content">
        @csrf
        <input type="hidden" name="aksi" value="tolak">
        <div class="modal-header"><h6 class="modal-title">Tolak absensi <span id="tolak-nama"></span></h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <label class="form-label">Alasan penolakan (dilihat siswa)</label>
            <input type="text" name="catatan" class="form-control" maxlength="255" required placeholder="Contoh: wajah tidak terlihat jelas / bukan foto siswa">
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-danger">Tolak</button></div>
    </form></div>
</div>
@endsection

@push('skrip')
<script>
document.getElementById('modal-foto').addEventListener('show.bs.modal', function (ev) {
    const t = ev.relatedTarget;
    document.getElementById('foto-besar').src = t.dataset.src;
    document.getElementById('foto-judul').textContent = t.dataset.judul;
});
document.getElementById('modal-tolak').addEventListener('show.bs.modal', function (ev) {
    const t = ev.relatedTarget;
    document.getElementById('form-tolak').action = t.dataset.aksi;
    document.getElementById('tolak-nama').textContent = t.dataset.nama;
});
</script>
@endpush
