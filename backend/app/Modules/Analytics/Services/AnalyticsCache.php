<?php

namespace App\Modules\Analytics\Services;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Analytics queries aggregate across potentially many issues — worth
 * caching — but must never show stale numbers after a write. Each
 * `remember*` call is paired with an explicit `forget*` call wired into
 * the actions that can change the underlying counts (see callers). A short
 * TTL is kept as a backstop only, not as the invalidation strategy.
 */
class AnalyticsCache
{
    private const TTL_SECONDS = 300;

    public function rememberProjectOverview(int $projectId, Closure $callback): array
    {
        return Cache::remember($this->projectOverviewKey($projectId), self::TTL_SECONDS, $callback);
    }

    public function forgetProjectOverview(int $projectId): void
    {
        Cache::forget($this->projectOverviewKey($projectId));
        Cache::forget($this->projectVelocityKey($projectId));
    }

    public function rememberProjectVelocity(int $projectId, Closure $callback): array
    {
        return Cache::remember($this->projectVelocityKey($projectId), self::TTL_SECONDS, $callback);
    }

    public function rememberOrganizationOverview(int $organizationId, Closure $callback): array
    {
        return Cache::remember($this->organizationOverviewKey($organizationId), self::TTL_SECONDS, $callback);
    }

    public function forgetOrganizationOverview(int $organizationId): void
    {
        Cache::forget($this->organizationOverviewKey($organizationId));
    }

    private function projectOverviewKey(int $projectId): string
    {
        return "analytics:project:{$projectId}:overview";
    }

    private function projectVelocityKey(int $projectId): string
    {
        return "analytics:project:{$projectId}:velocity";
    }

    private function organizationOverviewKey(int $organizationId): string
    {
        return "analytics:organization:{$organizationId}:overview";
    }
}
