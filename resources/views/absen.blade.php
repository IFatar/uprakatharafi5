@extends('layout')
@section('judul', 'Absen')
@section('isi')
<div class="d-flex flex-wrap justify-content-between align-items-start mb-3 gap-2">
    <div>
        <h4 class="mb-0">{{ $siswa->nama }}</h4>
        <div class="text-muted">NIS {{ $siswa->nis }} &middot; Kelas {{ $siswa->kelas->nama_kelas }} &middot; No. absen {{ $siswa->no_absen }}</div>
    </div>
    <div class="text-end">
        <div class="fw-semibold">{{ now()->translatedFormat('l, d F Y') }}</div>
        <div class="text-muted small">Jam server saat halaman dibuka: {{ now()->format('H:i') }}</div>
    </div>
</div>

{{-- ===== Status hari ini ===== --}}
@if ($hariIni)
    <div class="card mb-4 border-{{ $hariIni->warna_validasi }}">
        <div class="card-body">
            <div class="d-flex flex-wrap gap-3 align-items-center">
                @if ($hariIni->foto)
                    <img src="{{ route('foto', $hariIni) }}" alt="Foto absen" class="rounded" style="width:120px;height:90px;object-fit:cover;">
                @endif
                <div>
                    <div class="mb-1">
                        Absen hari ini:
                        <span class="badge bg-{{ $hariIni->warna }} {{ $hariIni->status === 'Terlambat' ? 'text-dark' : '' }}">{{ $hariIni->status }}</span>
                        <span class="badge bg-{{ $hariIni->warna_validasi }}">{{ $hariIni->teks_validasi }}</span>
                    </div>
                    @if ($hariIni->jam_masuk)<div class="small text-muted">Jam masuk {{ substr($hariIni->jam_masuk, 0, 5) }}@if ($hariIni->menit_telat) (terlambat {{ $hariIni->menit_telat }} menit)@endif</div>@endif
                    @if ($hariIni->keterangan && $hariIni->metode !== 'kamera')<div class="small text-muted">{{ $hariIni->keterangan }}</div>@endif
                    @if ($hadirHariIni && $hariIni->status_pulang)
                        <div class="small mt-1">
                            <span class="badge bg-{{ $hariIni->warna_pulang }}">{{ $hariIni->teks_pulang }}</span>
                            @if ($hariIni->keterangan_pulang && $hariIni->status_pulang === 'awal')<span class="text-muted">{{ $hariIni->keterangan_pulang }}</span>@endif
                            @if ($hariIni->bukti_pulang)<a href="{{ route('surat.pulang', $hariIni) }}" target="_blank">surat</a>@endif
                        </div>
                    @endif
                    @if ($hariIni->validasi === 'menunggu')<div class="small">Tunggu guru piket memeriksa absenmu.</div>@endif
                    @if ($hariIni->validasi === 'ditolak')
                        <div class="text-danger mt-1"><i class="bi bi-x-circle"></i> Ditolak guru piket: {{ $hariIni->catatan_validasi }}</div>
                        <div class="small">Kirim ulang absenmu di bawah. Kalau tidak diperbaiki, hari ini dicatat Alpa.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endif

{{-- ===== Absen pulang ===== --}}
@if ($bisaPulang)
    <div class="card mb-4 border-info">
        <div class="card-header"><i class="bi bi-box-arrow-right"></i> Absen pulang</div>
        <div class="card-body">
            @if ($statusPulang === 'normal')
                <div class="alert alert-success small">Absen pulang dibuka jam <strong>{{ $jamPulang['buka'] }}</strong> dan ditutup jam <strong>{{ $jamPulang['batas'] }}</strong>. Tekan tombol di bawah saat kamu akan pulang.</div>
                @if ($lokasi['aktif'])
                    <div class="alert alert-secondary small"><i class="bi bi-geo-alt"></i> Absen pulang hanya bisa di sekolah (radius {{ $lokasi['radius'] }} m). Izinkan akses <strong>lokasi</strong> dan nyalakan GPS saat browser meminta.</div>
                @endif
                <form method="POST" action="{{ route('absen.pulang') }}" id="form-pulang">
                    @csrf
                    <input type="hidden" name="lat" id="pl-lat"><input type="hidden" name="lng" id="pl-lng"><input type="hidden" name="akurasi" id="pl-aku">
                    <button class="btn btn-primary" id="btn-pulang"><i class="bi bi-box-arrow-right"></i> Absen pulang sekarang</button>
                    <span id="pulang-info" class="small text-muted ms-2"></span>
                </form>
            @else
                <div class="alert alert-secondary small">Jam pulang dibuka jam <strong>{{ $jamPulang['buka'] }}</strong>. Kalau kamu harus pulang <strong>lebih awal</strong> (izin, sakit, atau dispensasi), isi form di bawah dan lampirkan surat izin. Kehadiranmu hari ini <strong>tetap dihitung</strong>.</div>
                <form method="POST" action="{{ route('absen.pulang.awal') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Alasan</label>
                            <select name="alasan" class="form-select" required>
                                @foreach (['Izin', 'Sakit', 'Dispensasi'] as $al)<option value="{{ $al }}" @selected(old('alasan') === $al)>{{ $al }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-9">
                            <label class="form-label">Keterangan</label>
                            <input type="text" name="keterangan" value="{{ old('keterangan') }}" maxlength="255" class="form-control" placeholder="Contoh: dijemput orang tua untuk periksa ke dokter" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Surat izin pulang (foto atau PDF, JPG/PNG/PDF, maks. 5 MB)</label>
                            <input type="file" name="surat" accept="image/*,application/pdf" class="form-control" required>
                        </div>
                        <div class="col-12"><button class="btn btn-info text-white"><i class="bi bi-door-open"></i> Pulang awal sekarang</button> <span class="text-muted small ms-2">Jam pulang tercatat saat tombol ditekan.</span></div>
                    </div>
                </form>
            @endif
        </div>
    </div>
@elseif ($hadirHariIni && ! $hariIni->jam_pulang && $statusPulang === 'tutup' && ! $liburHariIni)
    <div class="alert alert-secondary small"><i class="bi bi-clock-history"></i> Absen pulang sudah ditutup (batas jam {{ $jamPulang['batas'] }}). Kalau kamu sudah pulang, hubungi admin.</div>
@endif

{{-- ===== Form absen ===== --}}
@if ($liburHariIni)
    <div class="alert alert-info"><i class="bi bi-calendar-x"></i> Hari ini libur: <strong>{{ $liburHariIni }}</strong>. Tidak perlu absen.</div>
@endif
@if ($bisaKirim)
    <div class="card mb-4">
        <div class="card-header">
            <ul class="nav nav-tabs card-header-tabs" role="tablist">
                <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-kamera" type="button"><i class="bi bi-camera"></i> Absen kamera</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-izin" type="button"><i class="bi bi-envelope-paper"></i> Izin / Sakit</button></li>
            </ul>
        </div>
        <div class="card-body tab-content">
            <div class="tab-pane fade show active" id="tab-kamera">
                @if ($statusSekarang === null)
                    <div class="alert alert-secondary mb-0">Absen belum dibuka. Absen dibuka mulai jam <strong>{{ $jam['buka'] }}</strong>.</div>
                @else
                    @if ($statusSekarang === 'Hadir')
                        <div class="alert alert-success small">Absen sebelum jam <strong>{{ $jam['terlambat'] }}</strong> dicatat <strong>Hadir</strong>.</div>
                    @elseif ($statusSekarang === 'Terlambat')
                        <div class="alert alert-warning small">Sekarang lewat jam {{ $jam['terlambat'] }}, absenmu dicatat <strong>Terlambat</strong>. Lewat jam {{ $jam['alpa'] }} dicatat Alpa.</div>
                    @else
                        <div class="alert alert-danger small">Sekarang lewat jam {{ $jam['alpa'] }}, absenmu dicatat <strong>Alpa</strong>. Kalau kamu sakit atau izin, pakai tab Izin / Sakit.</div>
                    @endif

                    @if ($lokasi['aktif'])
                        <div class="alert alert-secondary small"><i class="bi bi-geo-alt"></i> Absen kamera hanya bisa di sekolah (radius {{ $lokasi['radius'] }} m). Izinkan akses <strong>lokasi</strong> dan nyalakan GPS saat browser meminta.</div>
                    @endif

                    <div class="text-center">
                        <div id="kamera-pesan" class="alert alert-info small">Tekan "Buka kamera", izinkan akses kamera, lalu hadapkan wajahmu ke kamera.</div>
                        <div class="ratio ratio-4x3 bg-dark rounded overflow-hidden mx-auto" style="max-width: 420px;">
                            <video id="video" autoplay playsinline muted style="object-fit:cover; transform: scaleX(-1);"></video>
                            <img id="preview" alt="Hasil foto" class="d-none" style="object-fit:cover;">
                        </div>
                        <canvas id="canvas" class="d-none"></canvas>
                        <div class="mt-3 d-flex gap-2 justify-content-center">
                            <button type="button" id="btn-buka" class="btn btn-primary"><i class="bi bi-camera-video"></i> Buka kamera</button>
                            <button type="button" id="btn-foto" class="btn btn-success d-none"><i class="bi bi-camera"></i> Ambil foto</button>
                            <button type="button" id="btn-ulang" class="btn btn-outline-secondary d-none"><i class="bi bi-arrow-repeat"></i> Foto ulang</button>
                        </div>
                        <form method="POST" action="{{ route('absen.kamera') }}" id="form-kamera" class="mt-3 d-none mx-auto" style="max-width: 420px;">
                            @csrf
                            <input type="hidden" name="foto" id="foto-data">
                            <input type="hidden" name="lat" id="lok-lat"><input type="hidden" name="lng" id="lok-lng"><input type="hidden" name="akurasi" id="lok-aku">
                            <button class="btn btn-primary btn-lg w-100"><i class="bi bi-send"></i> Kirim absen</button>
                        </form>
                    </div>
                @endif
            </div>

            <div class="tab-pane fade" id="tab-izin">
                <form method="POST" action="{{ route('absen.izin') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select" required>
                                <option value="Izin" @selected(old('status') === 'Izin')>Izin</option>
                                <option value="Sakit" @selected(old('status') === 'Sakit')>Sakit</option>
                            </select>
                        </div>
                        <div class="col-md-9">
                            <label class="form-label">Keterangan</label>
                            <input type="text" name="keterangan" value="{{ old('keterangan') }}" maxlength="255" class="form-control" placeholder="Contoh: demam, istirahat di rumah" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Bukti (foto surat dokter / surat izin, JPG/PNG/PDF, maks. 5 MB)</label>
                            <input type="file" name="bukti" accept="image/*,application/pdf" class="form-control" required>
                        </div>
                        <div class="col-12"><button class="btn btn-primary">Ajukan</button> <span class="text-muted small ms-2">Akan diperiksa guru piket.</span></div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif

{{-- ===== Ringkasan bulan ini ===== --}}
<div class="card mb-4">
    <div class="card-header">Rekap bulan ini (yang sudah divalidasi)</div>
    <div class="card-body d-flex flex-wrap gap-2">
        @php
            $warnaRingkas = ['Hadir' => 'success', 'Terlambat' => 'warning', 'Izin' => 'info', 'Sakit' => 'primary', 'Alpa' => 'danger'];
        @endphp
        @foreach ($ringkas as $s => $n)
            <span class="badge bg-{{ $warnaRingkas[$s] }} {{ $s === 'Terlambat' ? 'text-dark' : '' }} fs-6">{{ $s }}: {{ $n }}</span>
        @endforeach
    </div>
</div>

{{-- ===== Riwayat ===== --}}
<div class="card">
    <div class="card-header">Riwayat absen</div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Tanggal</th><th>Status</th><th>Jam</th><th>Pulang</th><th>Validasi</th><th>Keterangan</th><th></th></tr></thead>
            <tbody>
            @forelse ($riwayat as $a)
                <tr>
                    <td>{{ $a->tanggal->translatedFormat('D, d M Y') }}</td>
                    <td><span class="badge bg-{{ $a->warna }} {{ $a->status === 'Terlambat' ? 'text-dark' : '' }}">{{ $a->status }}</span></td>
                    <td>{{ $a->jam_masuk ? substr($a->jam_masuk, 0, 5) : '-' }}</td>
                    <td class="small">
                        @if (in_array($a->status, ['Hadir', 'Terlambat']) && $a->status_pulang)
                            <span class="badge bg-{{ $a->warna_pulang }}">{{ $a->teks_pulang }}</span>
                            @if ($a->bukti_pulang)<a href="{{ route('surat.pulang', $a) }}" target="_blank">surat</a>@endif
                        @else
                            -
                        @endif
                    </td>
                    <td><span class="badge bg-{{ $a->warna_validasi }}">{{ $a->teks_validasi }}</span></td>
                    <td class="small">{{ $a->validasi === 'ditolak' && $a->catatan_validasi ? $a->catatan_validasi : $a->keterangan }}</td>
                    <td class="text-end">@if ($a->bukti)<a href="{{ route('bukti', $a) }}" target="_blank" class="small">bukti</a>@endif</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-3">Belum ada riwayat.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('skrip')
@if ($bisaPulang && $statusPulang === 'normal')
<script>
(function () {
    const form = document.getElementById('form-pulang'), btn = document.getElementById('btn-pulang'), info = document.getElementById('pulang-info');
    const geofence = @json($lokasi['aktif']);
    form.addEventListener('submit', function (ev) {
        if (!geofence || form.dataset.siap === '1') { btn.disabled = true; return; }
        ev.preventDefault();
        if (!navigator.geolocation) { info.textContent = 'Browser tidak mendukung lokasi, jadi absen pulang tidak bisa dikirim. Pakai browser lain.'; return; }
        btn.disabled = true;
        info.textContent = 'Mengambil lokasi... mohon tunggu sebentar.';
        navigator.geolocation.getCurrentPosition(function (p) {
            document.getElementById('pl-lat').value = p.coords.latitude;
            document.getElementById('pl-lng').value = p.coords.longitude;
            document.getElementById('pl-aku').value = Math.round(p.coords.accuracy);
            form.dataset.siap = '1';
            form.submit();
        }, function () {
            btn.disabled = false;
            info.textContent = 'Lokasi tidak bisa diambil. Nyalakan GPS dan izinkan lokasi di browser, lalu coba lagi.';
        }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
    });
})();
</script>
@endif
@if ($bisaKirim && $statusSekarang !== null)
<script>
(function () {
    const $ = (id) => document.getElementById(id);
    const video = $('video'), preview = $('preview'), canvas = $('canvas'), pesan = $('kamera-pesan');
    const btnBuka = $('btn-buka'), btnFoto = $('btn-foto'), btnUlang = $('btn-ulang');
    const form = $('form-kamera'), data = $('foto-data');
    const info = { nama: @json($siswa->nama), nis: @json($siswa->nis) };
    const geofence = @json($lokasi['aktif']);
    const lat = $('lok-lat'), lng = $('lok-lng'), aku = $('lok-aku'), btnKirim = form.querySelector('button');
    let stream = null;

    function tampil(teks, jenis) {
        pesan.className = 'alert alert-' + (jenis || 'info') + ' small';
        pesan.textContent = teks;
    }
    function berhenti() {
        if (stream) { stream.getTracks().forEach((t) => t.stop()); stream = null; }
    }

    async function buka() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            tampil('Kamera tidak bisa dipakai. Buka lewat HTTPS atau localhost, dan pakai browser terbaru.', 'danger');
            return;
        }
        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 960 } },
                audio: false,
            });
            video.srcObject = stream;
            await video.play();
            video.classList.remove('d-none');
            preview.classList.add('d-none');
            btnBuka.classList.add('d-none');
            btnFoto.classList.remove('d-none');
            tampil('Hadapkan wajahmu ke kamera, lalu tekan "Ambil foto".');
        } catch (e) {
            const ditolak = e && (e.name === 'NotAllowedError' || e.name === 'SecurityError');
            tampil(ditolak
                ? 'Izin kamera ditolak. Aktifkan izin kamera di pengaturan browser, lalu coba lagi.'
                : 'Kamera tidak ditemukan atau sedang dipakai aplikasi lain.', 'danger');
        }
    }

    function ambil() {
        const w = video.videoWidth, h = video.videoHeight;
        if (!w || !h) { tampil('Kamera belum siap, tunggu sebentar lalu coba lagi.', 'warning'); return; }

        const skala = Math.min(1, 640 / w);
        canvas.width = Math.round(w * skala);
        canvas.height = Math.round(h * skala);
        const c = canvas.getContext('2d');
        c.drawImage(video, 0, 0, canvas.width, canvas.height);

        // Stempel nama + waktu di foto (pelengkap bagi guru piket; waktu resmi tetap jam server)
        const teks = info.nama + ' | ' + info.nis + ' | ' + new Date().toLocaleString('id-ID');
        c.fillStyle = 'rgba(0,0,0,0.55)';
        c.fillRect(0, canvas.height - 26, canvas.width, 26);
        c.fillStyle = '#fff';
        c.font = '13px sans-serif';
        c.textBaseline = 'middle';
        c.fillText(teks, 8, canvas.height - 13);

        const url = canvas.toDataURL('image/jpeg', 0.8);
        data.value = url;
        preview.src = url;

        berhenti();
        video.classList.add('d-none');
        preview.classList.remove('d-none');
        btnFoto.classList.add('d-none');
        btnUlang.classList.remove('d-none');
        form.classList.remove('d-none');
        if (geofence) { ambilLokasi(); } else { tampil('Pastikan wajahmu terlihat jelas, lalu tekan "Kirim absen".'); }
    }

    // Ambil lokasi GPS setelah foto (hanya kalau admin mengaktifkan batas lokasi). Tombol kirim terkunci sampai lokasi didapat.
    function ambilLokasi() {
        lat.value = lng.value = aku.value = '';
        btnKirim.disabled = true;
        if (!navigator.geolocation) { tampil('Browser tidak mendukung lokasi, jadi absen tidak bisa dikirim. Pakai browser lain.', 'danger'); return; }
        tampil('Mengambil lokasi... mohon tunggu sebentar.', 'info');
        navigator.geolocation.getCurrentPosition(function (p) {
            lat.value = p.coords.latitude;
            lng.value = p.coords.longitude;
            aku.value = Math.round(p.coords.accuracy);
            btnKirim.disabled = false;
            tampil('Lokasi didapat (akurasi sekitar ' + aku.value + ' m). Pastikan wajahmu jelas, lalu tekan "Kirim absen".', 'success');
        }, function () {
            tampil('Lokasi tidak bisa diambil. Nyalakan GPS dan izinkan lokasi di browser, lalu tekan "Foto ulang".', 'danger');
        }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
    }

    function ulang() {
        data.value = '';
        form.classList.add('d-none');
        btnUlang.classList.add('d-none');
        buka();
    }

    btnBuka.addEventListener('click', buka);
    btnFoto.addEventListener('click', ambil);
    btnUlang.addEventListener('click', ulang);
    form.addEventListener('submit', function () { form.querySelector('button').disabled = true; });
    window.addEventListener('pagehide', berhenti);
})();
</script>
@endif
@endpush
