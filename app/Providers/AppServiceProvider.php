<?php

namespace App\Providers;

use App\Services\PepeBot\Clients\GeminiLlmClient;
use App\Services\PepeBot\Contracts\LlmClientInterface;
use App\Services\PepeBot\NullLlmClient;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(LlmClientInterface::class, function (): LlmClientInterface {
            if (! (bool) config('pepebot.enabled', false)) {
                return new NullLlmClient;
            }

            $provider = (string) config('pepebot.provider', 'gemini');

            $client = match ($provider) {
                'gemini' => new GeminiLlmClient,
                default => new NullLlmClient,
            };

            return $client->isConfigured() ? $client : new NullLlmClient;
        });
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
     * Configure application rate limiters.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('pepebot', function (Request $request): Limit {
            return Limit::perMinute(20)->by($request->ip() ?: 'unknown');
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

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
