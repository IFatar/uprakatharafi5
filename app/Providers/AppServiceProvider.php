<?php

namespace App\Providers;

use App\Models\Absensi;
use Carbon\Carbon;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id'); // nama hari & bulan bahasa Indonesia (translatedFormat)

        // Jumlah absensi yang menunggu validasi, ditampilkan sebagai badge di menu guru piket
        View::composer('layout', function ($view) {
            $u = auth()->user();
            $view->with('menungguCount', $u && $u->role === 'piket'
                ? Absensi::where('validasi', 'menunggu')->count()
                : 0);
        });
    }
}
