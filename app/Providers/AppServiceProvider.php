<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::before(function ($user) {
            return $user->hasRole('admin') ? true : null;
        });

        // Login and password recovery: 5 tries a minute for one account from one address,
        // and 30 a minute from one address across all accounts.
        RateLimiter::for('auth', function (Request $request): array {
            // The address is not validated yet here, so it may be an array.
            $email = is_string($request->input('email')) ? Str::lower($request->input('email')) : '';

            $tooMany = fn (Request $request, array $headers) => back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'Too many attempts. Try again in '.$headers['Retry-After'].' seconds.']);

            return [
                Limit::perMinute(5)
                    ->by($request->path().'|'.$email.'|'.$request->ip())
                    ->response($tooMany),
                Limit::perMinute(30)->by($request->path().'|'.$request->ip())->response($tooMany),
            ];
        });
    }
}
