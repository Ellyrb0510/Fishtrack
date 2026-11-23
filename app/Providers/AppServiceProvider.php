<?php

namespace App\Providers;

use App\Models\MonitoringSession;
use App\Models\User;
use Closure;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\HttpFoundation\Response;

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
        Gate::define('administer', static fn (User $user): bool => $user->isAdministrator());

        Route::bind('archivedMonitoringSession', static fn (string $value): MonitoringSession => MonitoringSession::withTrashed()->findOrFail($value));

        Password::defaults(static fn (): Password => Password::min(12)->rules([
            static function (string $attribute, mixed $value, Closure $fail): void {
                if (! is_string($value)) {
                    return;
                }

                if (str_contains($value, "\0")) {
                    $fail('The password contains an unsupported character.');

                    return;
                }

                if (config('hashing.driver') === 'bcrypt' && strlen($value) > 72) {
                    $fail('The password must be 72 bytes or fewer.');
                }
            },
        ]));

        RateLimiter::for('login', static function (Request $request): Limit {
            return Limit::perMinute(5)->by(Str::transliterate(
                Str::lower($request->string('email')).'|'.$request->ip(),
            ));
        });

        RateLimiter::for('register', static function (Request $request): Limit {
            return Limit::perMinute(3)->by($request->ip());
        });

        RateLimiter::for('video-upload', static function (Request $request): Limit {
            return Limit::perMinute(5)->by($request->user()?->getAuthIdentifier().'|'.$request->ip());
        });

        RateLimiter::for('video-processing', static function (Request $request): Limit {
            return Limit::perMinute(2)
                ->by($request->user()?->getAuthIdentifier().'|'.$request->ip())
                ->response(static function (Request $request, array $headers): Response {
                    $message = 'Too many requests to start video analysis. Wait a minute, then try again.';

                    if ($request->expectsJson()) {
                        return response()->json(['message' => $message], Response::HTTP_TOO_MANY_REQUESTS, $headers);
                    }

                    return to_route('monitoring-sessions.show', $request->route('monitoringSession'))
                        ->withErrors(['processing' => $message]);
                });
        });
    }
}
