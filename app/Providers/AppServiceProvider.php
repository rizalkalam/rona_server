<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $email = fn (Request $r) => is_string($r->input('email')) ? Str::lower($r->input('email')) : '';

        // Batas per IP dibuat longgar karena satu kelas bisa memakai Wi-Fi yang sama.
        RateLimiter::for('daftar', fn (Request $r) => Limit::perMinute(20)->by($r->ip()));
        RateLimiter::for('masuk', fn (Request $r) => [
            Limit::perMinute(5)->by('masuk:'.$email($r).'|'.$r->ip()),
            Limit::perMinute(60)->by('masuk-ip:'.$r->ip()),
        ]);
    }
}
