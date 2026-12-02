@extends('layout')
@section('judul', 'Import Siswa')
@section('isi')
<div class="row justify-content-center"><div class="col-lg-8">
    <h4><i class="bi bi-file-earmark-arrow-up"></i> Import siswa dari CSV</h4>
    <p class="text-muted">Tambahkan banyak siswa sekaligus. Akun siswa dibuat otomatis: username dan password awal = NIS.</p>

    <div class="card mb-3"><div class="card-body">
        <ol class="mb-3">
            <li>Unduh <a href="{{ route('siswa.import.template') }}">template CSV</a> dan buka di Excel.</li>
            <li>Isi kolom <code>nis</code>, <code>nama</code>, <code>kelas</code>, <code>jenis_kelamin</code> (L / P). Hapus dua baris contoh.</li>
            <li>Simpan: <em>File &gt; Save As &gt; CSV (Comma delimited)</em>. Format kolom NIS sebagai <strong>Text</strong> dulu supaya angka panjang tidak berubah.</li>
            <li>Unggah file di bawah.</li>
        </ol>

        <form method="POST" action="{{ route('siswa.import.proses') }}" enctype="multipart/form-data">
            @csrf
            <input type="file" name="berkas" accept=".csv,.txt,text/csv" class="form-control" required>
            <button class="btn btn-primary mt-3"><i class="bi bi-upload"></i> Impor siswa</button>
            <a href="{{ route('siswa.index') }}" class="btn btn-link mt-3">Batal</a>
        </form>
    </div></div>

    <div class="alert alert-secondary small mb-0">
        <strong>Kelas yang tersedia:</strong>
        @forelse ($kelas as $k)<span class="badge bg-secondary">{{ $k->nama_kelas }}</span> @empty belum ada kelas @endforelse
        <br>Penulisan kelas harus sama dengan daftar ini (huruf besar/kecil bebas).
        Kalau ada satu baris yang salah, <strong>tidak ada</strong> siswa yang diimpor dan semua kesalahan ditampilkan sekaligus.
        NIS yang sudah terdaftar dilewati, jadi file yang sama aman diunggah ulang.
    </div>
</div></div>
@endsection
