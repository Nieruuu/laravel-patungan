<?php

namespace App\Providers;

use App\Receipts\GeminiReceiptReader;
use App\Receipts\ReceiptReader;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ReceiptReader::class, GeminiReceiptReader::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureRateLimiting();
    }

    /**
     * Reading a receipt photo uses the AI quota, so one network may send
     * 5 photos an hour and 20 a day. Typing a receipt in has no limit.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('receipt-photos', function (Request $request) {
            $tooMany = fn () => back()->withErrors([
                'photo' => 'Batas baca struk tercapai. Coba lagi nanti atau isi manual.',
            ]);

            // Each limit needs its own key, or they would share one counter.
            return [
                Limit::perHour(5)->by('hour:'.$request->ip())->response($tooMany),
                Limit::perDay(20)->by('day:'.$request->ip())->response($tooMany),
            ];
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );
    }
}
