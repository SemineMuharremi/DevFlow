<?php

namespace App\Providers;

use App\Modules\Ai\Contracts\AiProvider;
use App\Modules\Ai\Providers\NullAiProvider;
use App\Modules\Ai\Providers\OpenAiProvider;
use App\Modules\Issues\Listeners\SeedDefaultReferenceData;
use App\Modules\Issues\Models\Issue;
use App\Modules\Organizations\Events\OrganizationCreated;
use App\Support\Tenancy\TenantContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(TenantContext::class);

        // Config-driven swap, never a code change (docs/08-ai-architecture.md §2).
        $this->app->singleton(AiProvider::class, function () {
            $provider = config('ai.default_provider');
            $apiKey = config('ai.openai.api_key');

            if ($provider === 'openai' && ! empty($apiKey)) {
                return new OpenAiProvider($apiKey, config('ai.openai.model'), config('ai.openai.base_url'));
            }

            return new NullAiProvider;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(OrganizationCreated::class, SeedDefaultReferenceData::class);

        // Polymorphic comments/activity logs store a stable alias, not a FQCN (docs/04-database-schema.md).
        Relation::enforceMorphMap(['issue' => Issue::class]);

        // General API default (NFR per docs/02-requirements.md).
        RateLimiter::for('api', function ($request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Stricter on auth endpoints to slow credential stuffing (docs/07-security.md).
        RateLimiter::for('auth', function ($request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        // Stricter still on AI endpoints — the most expensive calls (docs/08-ai-architecture.md).
        RateLimiter::for('ai', function ($request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });
    }
}
