@extends('layout')
@section('judul', 'Pengaturan')
@section('isi')
<div class="row justify-content-center"><div class="col-lg-8">
    <h4><i class="bi bi-clock-history"></i> Pengaturan waktu absensi</h4>
    <p class="text-muted">Atur kapan siswa dihitung Hadir, Terlambat, dan Alpa, serta jam absen pulang. Penilaian memakai jam server, bukan jam HP siswa.</p>

    <div class="card mb-4"><div class="card-body">
        <form method="POST" action="{{ route('pengaturan.update') }}">
            @csrf @method('PUT')
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Absen dibuka jam</label>
                    <input type="time" name="jam_buka" id="jam_buka" value="{{ old('jam_buka', $jam['buka']) }}" class="form-control" required>
                    <div class="form-text">Sebelum jam ini siswa belum bisa absen.</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Batas terlambat</label>
                    <input type="time" name="jam_batas_terlambat" id="jam_terlambat" value="{{ old('jam_batas_terlambat', $jam['terlambat']) }}" class="form-control" required>
                    <div class="form-text">Absen <em>setelah</em> jam ini = Terlambat.</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Batas Alpa</label>
                    <input type="time" name="jam_batas_alpa" id="jam_alpa" value="{{ old('jam_batas_alpa', $jam['alpa']) }}" class="form-control" required>
                    <div class="form-text">Absen <em>setelah</em> jam ini = Alpa.</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Jam pulang dibuka</label>
                    <input type="time" name="jam_pulang_buka" id="jam_pulang_buka" value="{{ old('jam_pulang_buka', $jam['pulang_buka']) }}" class="form-control" required>
                    <div class="form-text">Mulai jam ini siswa bisa absen pulang biasa. <em>Sebelum</em> jam ini hanya bisa pulang awal (izin/sakit/dispensasi + surat).</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Batas akhir absen pulang</label>
                    <input type="time" name="jam_pulang_batas" id="jam_pulang_batas" value="{{ old('jam_pulang_batas', $jam['pulang_batas']) }}" class="form-control" required>
                    <div class="form-text"><em>Setelah</em> jam ini absen pulang ditutup. Yang belum absen pulang ditandai "tidak absen pulang" (tetap dihitung hadir).</div>
                </div>
            </div>

            <div class="mt-4">
                <div class="small text-muted mb-1">Gambaran hasil:</div>
                <ul class="list-group">
                    <li class="list-group-item d-flex justify-content-between"><span><span class="badge bg-secondary">Belum dibuka</span> sebelum <b id="p-buka"></b></span></li>
                    <li class="list-group-item d-flex justify-content-between"><span><span class="badge bg-success">Hadir</span> <b id="p-h1"></b> s/d <b id="p-h2"></b></span></li>
                    <li class="list-group-item d-flex justify-content-between"><span><span class="badge bg-warning text-dark">Terlambat</span> lewat <b id="p-t1"></b> s/d <b id="p-t2"></b></span></li>
                    <li class="list-group-item d-flex justify-content-between"><span><span class="badge bg-danger">Alpa</span> lewat <b id="p-a"></b>, atau tidak absen sama sekali</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span><span class="badge bg-info">Pulang awal</span> sebelum <b id="p-pb1"></b> (wajib surat, tetap dihitung hadir)</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span><span class="badge bg-success">Pulang biasa</span> <b id="p-pb2"></b> s/d <b id="p-pt1"></b></span></li>
                    <li class="list-group-item d-flex justify-content-between"><span><span class="badge bg-secondary">Tidak absen pulang</span> lewat <b id="p-pt2"></b> (tetap dihitung hadir)</span></li>
                </ul>
            </div>

            <button class="btn btn-primary mt-4">Simpan pengaturan</button>
        </form>
    </div></div>
    <h4><i class="bi bi-geo-alt"></i> Batas lokasi sekolah</h4>
    <p class="text-muted">Kalau aktif, absen kamera hanya diterima saat HP siswa berada dalam radius tertentu dari sekolah. Izin/Sakit tidak dibatasi lokasi.</p>
    <div class="card mb-4"><div class="card-body">
        <form method="POST" action="{{ route('pengaturan.lokasi') }}">
            @csrf @method('PUT')
            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" role="switch" name="lokasi_aktif" id="lokasi_aktif" value="1" @checked(old('lokasi_aktif', $lokasi['aktif'] ? '1' : null))>
                <label class="form-check-label" for="lokasi_aktif">Aktifkan batas lokasi</label>
            </div>
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">Latitude</label>
                    <input type="text" inputmode="decimal" name="lokasi_lat" id="lokasi_lat" value="{{ old('lokasi_lat', $lokasi['lat']) }}" class="form-control" placeholder="-6.3012345"></div>
                <div class="col-md-4"><label class="form-label">Longitude</label>
                    <input type="text" inputmode="decimal" name="lokasi_lng" id="lokasi_lng" value="{{ old('lokasi_lng', $lokasi['lng']) }}" class="form-control" placeholder="107.1456789"></div>
                <div class="col-md-4"><label class="form-label">Radius (meter)</label>
                    <input type="number" name="lokasi_radius" value="{{ old('lokasi_radius', $lokasi['radius']) }}" min="30" max="2000" class="form-control" required>
                    <div class="form-text">Saran 150-300 m. GPS di dalam gedung bisa meleset puluhan meter.</div></div>
            </div>
            <div class="mt-3 d-flex flex-wrap gap-2 align-items-center">
                <button type="button" id="btn-lokasi" class="btn btn-outline-primary btn-sm"><i class="bi bi-crosshair"></i> Pakai lokasi saya sekarang</button>
                @if ($lokasi['lat'] !== null)<a class="small" target="_blank" rel="noopener" href="https://www.google.com/maps?q={{ $lokasi['lat'] }},{{ $lokasi['lng'] }}">Lihat titik tersimpan di peta</a>@endif
                <span id="lokasi-info" class="small text-muted"></span>
            </div>
            <div class="form-text mt-2">Tekan tombol di atas saat kamu <strong>berada di sekolah</strong> (lebih baik di tengah area sekolah), lalu simpan. Butuh HTTPS atau localhost dan izin lokasi browser.</div>
            <button class="btn btn-primary mt-3">Simpan batas lokasi</button>
        </form>
    </div></div>

</div></div>
@endsection

@push('skrip')
<script>
(function () {
    const b = document.getElementById('jam_buka'), t = document.getElementById('jam_terlambat'), a = document.getElementById('jam_alpa');
    const pb = document.getElementById('jam_pulang_buka'), pt = document.getElementById('jam_pulang_batas');
    function ubah() {
        document.getElementById('p-buka').textContent = b.value;
        document.getElementById('p-h1').textContent = b.value;
        document.getElementById('p-h2').textContent = t.value;
        document.getElementById('p-t1').textContent = t.value;
        document.getElementById('p-t2').textContent = a.value;
        document.getElementById('p-a').textContent = a.value;
        document.getElementById('p-pb1').textContent = pb.value;
        document.getElementById('p-pb2').textContent = pb.value;
        document.getElementById('p-pt1').textContent = pt.value;
        document.getElementById('p-pt2').textContent = pt.value;
    }
    [b, t, a, pb, pt].forEach((el) => el.addEventListener('input', ubah));
    ubah();
})();

(function () {
    const btn = document.getElementById('btn-lokasi'), info = document.getElementById('lokasi-info');
    btn.addEventListener('click', function () {
        if (!navigator.geolocation) { info.textContent = 'Browser tidak mendukung lokasi.'; return; }
        info.textContent = 'Mengambil lokasi...';
        navigator.geolocation.getCurrentPosition(function (p) {
            document.getElementById('lokasi_lat').value = p.coords.latitude.toFixed(7);
            document.getElementById('lokasi_lng').value = p.coords.longitude.toFixed(7);
            info.textContent = 'Terisi (akurasi sekitar ' + Math.round(p.coords.accuracy) + ' m). Jangan lupa simpan.';
        }, function () {
            info.textContent = 'Gagal mengambil lokasi. Izinkan akses lokasi di browser (perlu HTTPS atau localhost).';
        }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
    });
})();
</script>
@endpush
