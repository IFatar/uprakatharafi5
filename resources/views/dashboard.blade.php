@extends('layout')
@section('judul', 'Dashboard')
@section('isi')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h4 class="mb-0">Dashboard</h4>
    <span class="text-muted">{{ \Carbon\Carbon::parse($today)->translatedFormat('l, d F Y') }}</span>
</div>

@if ($libur)
    <div class="alert alert-info"><i class="bi bi-calendar-x"></i> Hari ini libur: <strong>{{ $libur }}</strong>. Siswa tidak perlu absen dan tidak akan ditandai Alpa.</div>
@endif

@if (auth()->user()->role === 'piket' && $menungguSemua > 0)
    <div class="alert alert-warning d-flex justify-content-between align-items-center">
        <span><i class="bi bi-hourglass-split"></i> <strong>{{ $menungguSemua }}</strong> absensi menunggu validasi kamu.</span>
        <a href="{{ route('validasi.index') }}" class="btn btn-sm btn-warning">Validasi sekarang</a>
    </div>
@elseif (auth()->user()->role === 'admin' && $menungguSemua > 0)
    <div class="alert alert-info"><i class="bi bi-hourglass-split"></i> {{ $menungguSemua }} absensi masih menunggu validasi guru piket.</div>
@endif

@php
    $warna = ['Hadir' => 'success', 'Terlambat' => 'warning', 'Izin / Sakit' => 'info', 'Alpa' => 'danger'];
@endphp
<div class="row g-3 mb-3">
    @foreach ($ringkas as $label => $n)
        <div class="col-6 col-md-3">
            <div class="card border-{{ $warna[$label] }}"><div class="card-body text-center">
                <div class="display-6 text-{{ $warna[$label] }}">{{ $n }}</div>
                <div class="text-muted">{{ $label }}</div>
            </div></div>
        </div>
    @endforeach
</div>
<div class="row g-3 mb-4">
    <div class="col-6"><div class="card"><div class="card-body text-center"><div class="h3 mb-0">{{ $menunggu }}</div><div class="text-muted">Menunggu validasi (hari ini)</div></div></div></div>
    <div class="col-6"><div class="card"><div class="card-body text-center"><div class="h3 mb-0">{{ $belum }}</div><div class="text-muted">Belum absen (dari {{ $totalSiswa }} siswa)</div></div></div></div>
</div>

<div class="card mb-4">
    <div class="card-header">Absen pulang hari ini (dari siswa yang hadir)</div>
    <div class="card-body d-flex flex-wrap gap-2">
        <span class="badge bg-success fs-6">Pulang biasa: {{ $pulang['normal'] }}</span>
        <span class="badge bg-info fs-6">Pulang awal: {{ $pulang['awal'] }}</span>
        <span class="badge bg-secondary fs-6">Tidak absen pulang: {{ $pulang['tidak'] }}</span>
        <span class="badge bg-light text-dark border fs-6">Belum pulang: {{ $pulang['belum'] }}</span>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">Kehadiran per kelas (Hadir + Terlambat, sudah divalidasi)</div>
    <div class="card-body">
        @foreach ($perKelas as $p)
            <div class="mb-3">
                <div class="d-flex justify-content-between"><strong>{{ $p['kelas']->nama_kelas }}</strong><span>{{ $p['hadir'] }} / {{ $p['kelas']->siswa_count }} siswa ({{ $p['persen'] }}%)</span></div>
                <div class="progress"><div class="progress-bar bg-success" style="width: {{ $p['persen'] }}%"></div></div>
            </div>
        @endforeach
    </div>
</div>

<div class="card">
    <div class="card-body small text-muted">
        Aturan waktu saat ini: absen dibuka <strong>{{ $jam['buka'] }}</strong> &middot;
        Hadir sampai <strong>{{ $jam['terlambat'] }}</strong> &middot;
        Terlambat sampai <strong>{{ $jam['alpa'] }}</strong> &middot;
        Alpa setelah <strong>{{ $jam['alpa'] }}</strong> &middot;
        Absen pulang <strong>{{ $jam['pulang_buka'] }}</strong> s/d <strong>{{ $jam['pulang_batas'] }}</strong> (sebelumnya hanya pulang awal dengan surat).
        @if (auth()->user()->role === 'admin')<a href="{{ route('pengaturan') }}">Ubah</a>@endif
    </div>
</div>
@endsection
