<?php

namespace App\Providers;

use App\Models\Admin;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\HttpFoundation\Response;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Gate::define('manage-backend', fn ($user): bool => $user instanceof Admin);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('admin-login', function (Request $request): Limit {
            $email = mb_strtolower(trim((string) $request->input('email')));
            $signature = hash('sha256', $email.'|'.$request->ip());

            return Limit::perMinute(5)
                ->by($signature)
                ->response(function (Request $request, array $headers) use ($email): Response {
                    $seconds = max(1, (int) ($headers['Retry-After'] ?? 60));
                    $message = "Too many attempts. Please try again in {$seconds} seconds.";

                    if ($request->expectsJson()) {
                        return response()->json(['message' => $message], 429, $headers);
                    }

                    return response()->view('admin-login', [
                        'email' => $request->input('email', $email),
                        'rateLimitMessage' => $message,
                    ], 429, $headers);
                });
        });
    }
}
