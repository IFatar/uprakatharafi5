<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Absensi') - Absensi Sekolah</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/cosmo/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        .foto-thumb { width: 64px; height: 48px; object-fit: cover; border-radius: 6px; cursor: pointer; }
        @media print { .d-print-none { display: none !important; } }
    </style>
</head>
<body class="bg-light">
@php
    $role = auth()->user()->role;
@endphp
<nav class="navbar navbar-expand-lg navbar-dark bg-primary d-print-none">
    <div class="container">
        <a class="navbar-brand" href="{{ route('dashboard') }}"><i class="bi bi-camera-fill"></i> Absensi Sekolah</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav me-auto">
                @if ($role === 'siswa')
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('absen') ? 'active' : '' }}" href="{{ route('absen') }}">Absen</a></li>
                @else
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">Dashboard</a></li>
                @endif
                @if ($role === 'piket')
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('validasi.*') ? 'active' : '' }}" href="{{ route('validasi.index') }}">
                            Validasi @if ($menungguCount > 0)<span class="badge bg-warning text-dark">{{ $menungguCount }}</span>@endif
                        </a>
                    </li>
                @endif
                @if ($role === 'admin')
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('absensi.harian') ? 'active' : '' }}" href="{{ route('absensi.harian') }}">Absensi Harian</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('siswa.*') ? 'active' : '' }}" href="{{ route('siswa.index') }}">Data Siswa</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('piket.*') ? 'active' : '' }}" href="{{ route('piket.index') }}">Guru Piket</a></li>
                @endif
                @if (in_array($role, ['admin', 'piket']))
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('laporan*') ? 'active' : '' }}" href="{{ route('laporan') }}">Laporan</a></li>
                @endif
                @if ($role === 'admin')
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('libur.*') ? 'active' : '' }}" href="{{ route('libur.index') }}">Hari Libur</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('pengaturan*') ? 'active' : '' }}" href="{{ route('pengaturan') }}">Pengaturan</a></li>
                @endif
            </ul>
            <div class="d-flex align-items-center gap-2 text-white">
                <a href="{{ route('akun') }}" class="text-white text-decoration-none small">
                    <i class="bi bi-person-circle"></i> {{ auth()->user()->name }} <span class="badge bg-light text-primary">{{ $role === 'piket' ? 'guru piket' : $role }}</span>
                </a>
                <a href="{{ route('akun') }}" class="btn btn-sm btn-outline-light" title="Ganti password saya"><i class="bi bi-key"></i> Ganti password</a>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="btn btn-sm btn-outline-light">Keluar</button>
                </form>
            </div>
        </div>
    </div>
</nav>

<main class="container py-4">
    @if (session('ok'))<div class="alert alert-success alert-dismissible fade show">{{ session('ok') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif
    @if (session('error'))<div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif
    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    @yield('isi')
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('skrip')
</body>
</html>
