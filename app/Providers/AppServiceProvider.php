<?php

namespace App\Providers;

use App\Services\DashboardService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));

        // Saat development: tolak lazy loading & atribut yang tidak dikenal
        // supaya bug query (N+1) dan mass assignment cepat ketahuan.
        Model::shouldBeStrict(! $this->app->isProduction());

        // Di produksi, perintah berbahaya seperti migrate:fresh diblokir.
        DB::prohibitDestructiveCommands($this->app->isProduction());

        // Password admin: minimal 10 karakter, ada huruf, angka, dan simbol.
        Password::defaults(fn () => Password::min(10)->letters()->numbers()->symbols());

        // Batas request API: 60 per menit per admin.
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(60)->by($r->user()?->id ?: $r->ip()));

        Paginator::defaultView('partials.pagination');

        // Angka menu "Transaksi Cepat" di sidebar (hanya dihitung saat sidebar tampil).
        View::composer('partials.sidebar', fn ($view) => $view->with(
            'openSales', auth()->check() ? app(DashboardService::class)->openSaleCounts() : []
        ));

        // @rupiah($angka) di Blade -> Rp1.500.000
        Blade::directive('rupiah', fn ($e) => "<?php echo e(\\App\\Support\\Rupiah::format($e)); ?>");
    }
}
