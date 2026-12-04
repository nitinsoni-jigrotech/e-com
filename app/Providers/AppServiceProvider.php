<?php

namespace App\Providers;

use App\Models\Order;
use App\Policies\OrderPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Order::class, OrderPolicy::class);

        RateLimiter::for('device-search', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip() ?: 'guest');
        });

        RateLimiter::for('cart-coupon', function (Request $request) {
            return Limit::perMinute(15)->by(($request->user()?->id ?: $request->session()->getId()) . '|' . $request->ip());
        });

        RateLimiter::for('checkout', function (Request $request) {
            return Limit::perMinute(10)->by(($request->user()?->id ?: $request->session()->getId()) . '|' . $request->ip());
        });

        RateLimiter::for('track-order', function (Request $request) {
            return Limit::perMinute(15)->by($request->ip() ?: 'guest');
        });
    }
}
