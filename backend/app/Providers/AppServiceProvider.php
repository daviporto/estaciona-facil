<?php

namespace App\Providers;

use App\Contracts\RotativoBhApi;
use App\Services\Rotativo\MockRotativoBhApi;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(RotativoBhApi::class, function (): RotativoBhApi {
            $driver = config('rotativo.driver');

            return match ($driver) {
                'mock' => new MockRotativoBhApi,
                default => throw new InvalidArgumentException(
                    "Driver de rotativo não suportado: {$driver}. Use ROTATIVO_DRIVER=mock.",
                ),
            };
        });
    }

    public function boot(): void
    {
        RateLimiter::for('auth', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });
    }
}
