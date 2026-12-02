@extends('layout')
@section('judul', 'Laporan Kehadiran')
@section('isi')
@php
    $param = ['jenis' => $jenis, 'kelas_id' => $kelas?->id, 'minggu' => $minggu, 'bulan' => $bulan, 'semester' => $semester];
    // "2026-1" = Ganjil 2026/2027 (Jul-Des 2026), "2026-2" = Genap 2026/2027 (Jan-Jun 2027)
    $opsiSemester = [];
    for ($t = today()->year; $t >= today()->year - 3; $t--) {
        $opsiSemester[$t . '-2'] = 'Genap ' . $t . '/' . ($t + 1);
        $opsiSemester[$t . '-1'] = 'Ganjil ' . $t . '/' . ($t + 1);
    }
    if (! isset($opsiSemester[$semester])) { $opsiSemester[$semester] = $semester; }
@endphp
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h4 class="mb-0"><i class="bi bi-file-earmark-bar-graph"></i> Laporan kehadiran</h4>
    <div class="d-print-none">
        @if ($kelas)
            <a href="{{ route('laporan.export', $param) }}" class="btn btn-outline-success btn-sm"><i class="bi bi-download"></i> Export CSV</a>
            <button onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer"></i> Cetak</button>
        @endif
    </div>
</div>

<form method="GET" class="row g-2 mb-3 d-print-none">
    <div class="col-sm-3 col-md-2">
        <select name="jenis" class="form-select" onchange="this.form.submit()">
            <option value="minggu" @selected($jenis === 'minggu')>Mingguan</option>
            <option value="bulan" @selected($jenis === 'bulan')>Bulanan</option>
            <option value="semester" @selected($jenis === 'semester')>Semester</option>
        </select>
    </div>
    <div class="col-sm-4 col-md-3">
        @if ($jenis === 'minggu')
            <input type="week" name="minggu" value="{{ $minggu }}" class="form-control" onchange="this.form.submit()">
        @elseif ($jenis === 'bulan')
            <input type="month" name="bulan" value="{{ $bulan }}" class="form-control" onchange="this.form.submit()">
        @else
            <select name="semester" class="form-select" onchange="this.form.submit()">
                @foreach ($opsiSemester as $v => $t)<option value="{{ $v }}" @selected($semester === $v)>{{ $t }}</option>@endforeach
            </select>
        @endif
    </div>
    <div class="col-sm-4 col-md-3">
        <select name="kelas_id" class="form-select" onchange="this.form.submit()">
            @foreach ($kelasList as $k)<option value="{{ $k->id }}" @selected($kelas && $kelas->id === $k->id)>{{ $k->nama_kelas }}</option>@endforeach
        </select>
    </div>
</form>

@if ($kelas)
    <p class="mb-3">Kelas <strong>{{ $kelas->nama_kelas }}</strong> &middot; {{ $label }}
        ({{ $awal->translatedFormat('d M Y') }} s/d {{ $akhir->translatedFormat('d M Y') }})
        &middot; <strong>{{ $jumlahHari }}</strong> hari sekolah (tanpa Sabtu/Minggu dan hari libur, sampai hari terakhir yang sudah selesai).</p>

    @if ($jumlahHari === 0)
        <div class="alert alert-secondary">Belum ada hari sekolah yang selesai di periode ini.</div>
    @else
        <div class="row g-3 mb-3">
            <div class="col-lg-7">
                <div class="card h-100"><div class="card-header">Tren kehadiran kelas {{ $kelas->nama_kelas }} (% Hadir + Terlambat)</div>
                    <div class="card-body"><canvas id="grafik-tren" height="140"></canvas></div></div>
            </div>
            <div class="col-lg-5">
                <div class="card h-100"><div class="card-header">Komposisi status</div>
                    <div class="card-body"><canvas id="grafik-status" height="200"></canvas></div></div>
            </div>
            <div class="col-12">
                <div class="card"><div class="card-header">Perbandingan antar kelas pada periode ini</div>
                    <div class="card-body"><canvas id="grafik-kelas" height="70"></canvas></div></div>
            </div>
        </div>
    @endif

    <div class="card">
        <div class="table-responsive">
            <table class="table table-sm table-bordered align-middle mb-0">
                <thead class="table-light"><tr><th>No</th><th>NIS</th><th>Nama</th><th class="text-center">Hadir</th><th class="text-center">Terlambat</th><th class="text-center">Izin</th><th class="text-center">Sakit</th><th class="text-center">Alpa</th><th class="text-center" title="Hari sekolah yang belum punya catatan tervalidasi">Belum tercatat</th><th class="text-center">Kehadiran</th></tr></thead>
                <tbody>
                @foreach ($rows as $r)
                    <tr>
                        <td>{{ $r['s']->no_absen }}</td><td>{{ $r['s']->nis }}</td><td>{{ $r['s']->nama }}</td>
                        @foreach ($r['c'] as $n)<td class="text-center">{{ $n }}</td>@endforeach
                        <td class="text-center text-muted">{{ $r['kosong'] }}</td>
                        <td class="text-center fw-bold {{ $jumlahHari && $r['persen'] < 75 ? 'text-danger' : '' }}">{{ $r['persen'] }}%</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <p class="text-muted small mt-2">
        Hanya absensi yang sudah divalidasi yang dihitung. Kehadiran = (Hadir + Terlambat) dibagi jumlah hari sekolah. Persen merah = di bawah 75%.
        "Belum tercatat" = hari sekolah tanpa catatan tervalidasi (masih menunggu piket, atau belum diproses Alpa otomatis).
        Hari libur diatur admin di menu Hari Libur.
    </p>
@else
    <div class="alert alert-secondary">Belum ada kelas.</div>
@endif
@endsection

@if ($kelas && $jumlahHari > 0)
@push('skrip')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
(function () {
    const tren = @json($tren);
    const total = @json($total);
    const banding = @json($banding);

    new Chart(document.getElementById('grafik-tren'), {
        type: 'line',
        data: {
            labels: tren.map((t) => t.label),
            datasets: [{ label: '% masuk', data: tren.map((t) => t.persen), borderColor: '#2780e3', backgroundColor: 'rgba(39,128,227,.15)', fill: true, tension: .25 }],
        },
        options: { scales: { y: { min: 0, max: 100, ticks: { callback: (v) => v + '%' } } }, plugins: { legend: { display: false } } },
    });

    const warna = { Hadir: '#3fb618', Terlambat: '#ff7518', Izin: '#9954bb', Sakit: '#2780e3', Alpa: '#ff0039' };
    new Chart(document.getElementById('grafik-status'), {
        type: 'doughnut',
        data: { labels: Object.keys(total), datasets: [{ data: Object.values(total), backgroundColor: Object.keys(total).map((k) => warna[k]) }] },
        options: { plugins: { legend: { position: 'bottom' } } },
    });

    new Chart(document.getElementById('grafik-kelas'), {
        type: 'bar',
        data: { labels: banding.map((b) => b.kelas), datasets: [{ label: '% masuk', data: banding.map((b) => b.persen), backgroundColor: '#2780e3' }] },
        options: { scales: { y: { min: 0, max: 100, ticks: { callback: (v) => v + '%' } } }, plugins: { legend: { display: false } } },
    });
})();
</script>
@endpush
@endif
