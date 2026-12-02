@extends('layout')
@section('judul', 'Absensi Harian')
@section('isi')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h4 class="mb-0"><i class="bi bi-calendar-check"></i> Absensi harian</h4>
    <span class="text-muted">{{ \Carbon\Carbon::parse($tanggal)->translatedFormat('l, d F Y') }}</span>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-sm-4 col-md-3"><input type="date" name="tanggal" value="{{ $tanggal }}" class="form-control" onchange="this.form.submit()"></div>
    <div class="col-sm-4 col-md-3">
        <select name="kelas_id" class="form-select" onchange="this.form.submit()">
            @foreach ($kelasList as $k)<option value="{{ $k->id }}" @selected($kelasId == $k->id)>{{ $k->nama_kelas }}</option>@endforeach
        </select>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>No</th><th>Nama</th><th>Status</th><th>Jam</th><th>Pulang</th><th>Validasi</th><th>Foto/Bukti</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            @forelse ($siswa as $s)
                @php
                    $a = $s->absensi->first();
                    $hadir = $a && in_array($a->status, ['Hadir', 'Terlambat'], true); // hanya yang hadir punya data pulang
                @endphp
                <tr>
                    <td>{{ $s->no_absen }}</td>
                    <td>{{ $s->nama }}<div class="small text-muted">{{ $s->nis }}</div></td>
                    <td>
                        @if ($a)
                            <span class="badge bg-{{ $a->warna }} {{ $a->status === 'Terlambat' ? 'text-dark' : '' }}">{{ $a->status }}</span>
                            @if ($a->keterangan)<div class="small text-muted">{{ $a->keterangan }}</div>@endif
                        @else
                            <span class="text-muted">Belum absen</span>
                        @endif
                    </td>
                    <td>{{ $a && $a->jam_masuk ? substr($a->jam_masuk, 0, 5) : '-' }}</td>
                    <td class="small">
                        @if ($hadir)
                            @if ($a->status_pulang)
                                <span class="badge bg-{{ $a->warna_pulang }}">{{ $a->teks_pulang }}</span>
                                @if ($a->keterangan_pulang && $a->status_pulang === 'awal')<div class="text-muted">{{ $a->keterangan_pulang }}</div>@endif
                                @if ($a->bukti_pulang)<a href="{{ route('surat.pulang', $a) }}" target="_blank">surat</a>@endif
                            @else
                                <span class="text-muted">Belum pulang</span>
                            @endif
                        @else
                            -
                        @endif
                    </td>
                    <td>@if ($a)<span class="badge bg-{{ $a->warna_validasi }}">{{ $a->teks_validasi }}</span>@endif</td>
                    <td>
                        @if ($a && $a->foto)
                            <img src="{{ route('foto', $a) }}" loading="lazy" alt="Foto" class="foto-thumb" data-bs-toggle="modal" data-bs-target="#modal-foto" data-src="{{ route('foto', $a) }}" data-judul="{{ $s->nama }}">
                        @endif
                        @if ($a && $a->bukti)<a href="{{ route('bukti', $a) }}" target="_blank" class="small">bukti</a>@endif
                    </td>
                    <td class="text-end text-nowrap">
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modal-ubah"
                                data-siswa="{{ $s->id }}" data-nama="{{ $s->nama }}" data-status="{{ $a->status ?? 'Hadir' }}">Ubah</button>
                        @if ($hadir)
                            <button type="button" class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#modal-pulang"
                                    data-siswa="{{ $s->id }}" data-nama="{{ $s->nama }}"
                                    data-jenis="{{ $a->status_pulang ?? 'kosong' }}" data-jam="{{ $a->jam_pulang ? substr($a->jam_pulang, 0, 5) : '' }}"
                                    data-alasan="{{ $a->alasan_pulang ?? 'Izin' }}" data-ket="{{ $a->status_pulang && $a->status_pulang !== 'tidak_absen' ? $a->keterangan_pulang : '' }}"
                                    data-surat="{{ $a->bukti_pulang ? route('surat.pulang', $a) : '' }}">Ubah pulang</button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">Belum ada siswa di kelas ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<p class="text-muted small mt-2">Validasi foto &amp; izin/sakit dilakukan guru piket. Perubahan oleh admin di sini langsung berstatus disetujui.</p>

<div class="modal fade" id="modal-ubah" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered"><form method="POST" action="{{ route('absensi.manual') }}" class="modal-content">
        @csrf
        <input type="hidden" name="siswa_id" id="ubah-siswa">
        <input type="hidden" name="tanggal" value="{{ $tanggal }}">
        <div class="modal-header"><h6 class="modal-title">Ubah absensi: <span id="ubah-nama"></span></h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="mb-3"><label class="form-label">Status</label>
                <select name="status" id="ubah-status" class="form-select">
                    @foreach (['Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa'] as $st)<option>{{ $st }}</option>@endforeach
                </select></div>
            <div class="mb-0"><label class="form-label">Keterangan (opsional)</label><input type="text" name="keterangan" class="form-control" maxlength="255"></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div>
    </form></div>
</div>

<div class="modal fade" id="modal-pulang" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered"><form method="POST" action="{{ route('absensi.pulang') }}" enctype="multipart/form-data" class="modal-content">
        @csrf
        <input type="hidden" name="siswa_id" id="pulang-siswa">
        <input type="hidden" name="tanggal" value="{{ $tanggal }}">
        <div class="modal-header"><h6 class="modal-title">Ubah data pulang: <span id="pulang-nama"></span></h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="mb-3"><label class="form-label">Jenis pulang</label>
                <select name="jenis" id="pulang-jenis" class="form-select">
                    <option value="kosong">Belum pulang (kosongkan)</option>
                    <option value="normal">Pulang biasa</option>
                    <option value="awal">Pulang awal (izin / sakit / dispensasi)</option>
                    <option value="tidak_absen">Tidak absen pulang</option>
                </select>
                <div class="form-text">Status Hadir/Terlambat siswa tidak berubah.</div>
            </div>
            <div class="mb-3" id="grup-jam"><label class="form-label">Jam pulang</label><input type="time" name="jam_pulang" id="pulang-jam" class="form-control"></div>
            <div class="mb-3" id="grup-alasan"><label class="form-label">Alasan pulang awal</label>
                <select name="alasan_pulang" id="pulang-alasan" class="form-select">
                    @foreach (['Izin', 'Sakit', 'Dispensasi'] as $al)<option>{{ $al }}</option>@endforeach
                </select>
            </div>
            <div class="mb-3"><label class="form-label">Keterangan (opsional)</label><input type="text" name="keterangan_pulang" id="pulang-ket" class="form-control" maxlength="255"></div>
            <div class="mb-0" id="grup-surat"><label class="form-label">Surat izin pulang (opsional, ganti surat)</label>
                <input type="file" name="surat" accept="image/*,application/pdf" class="form-control">
                <div class="form-text"><a href="#" id="pulang-surat-lama" target="_blank" class="d-none">Lihat surat saat ini</a></div>
            </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div>
    </form></div>
</div>

<div class="modal fade" id="modal-foto" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content">
        <div class="modal-header"><h6 class="modal-title" id="foto-judul"></h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body text-center"><img id="foto-besar" class="img-fluid rounded" alt="Foto absen"></div>
    </div></div>
</div>
@endsection

@push('skrip')
<script>
document.getElementById('modal-ubah').addEventListener('show.bs.modal', function (ev) {
    const t = ev.relatedTarget;
    document.getElementById('ubah-siswa').value = t.dataset.siswa;
    document.getElementById('ubah-nama').textContent = t.dataset.nama;
    document.getElementById('ubah-status').value = t.dataset.status;
});
(function () {
    const jenis = document.getElementById('pulang-jenis');
    function atur() {
        const j = jenis.value;
        document.getElementById('grup-jam').classList.toggle('d-none', !(j === 'normal' || j === 'awal'));
        document.getElementById('grup-alasan').classList.toggle('d-none', j !== 'awal');
        document.getElementById('grup-surat').classList.toggle('d-none', j !== 'awal');
    }
    jenis.addEventListener('change', atur);
    document.getElementById('modal-pulang').addEventListener('show.bs.modal', function (ev) {
        const t = ev.relatedTarget;
        document.getElementById('pulang-siswa').value = t.dataset.siswa;
        document.getElementById('pulang-nama').textContent = t.dataset.nama;
        jenis.value = t.dataset.jenis;
        document.getElementById('pulang-jam').value = t.dataset.jam;
        document.getElementById('pulang-alasan').value = t.dataset.alasan;
        document.getElementById('pulang-ket').value = t.dataset.ket;
        const lama = document.getElementById('pulang-surat-lama');
        lama.classList.toggle('d-none', !t.dataset.surat);
        lama.href = t.dataset.surat || '#';
        atur();
    });
})();
document.getElementById('modal-foto').addEventListener('show.bs.modal', function (ev) {
    const t = ev.relatedTarget;
    document.getElementById('foto-besar').src = t.dataset.src;
    document.getElementById('foto-judul').textContent = t.dataset.judul;
});
</script>
@endpush
