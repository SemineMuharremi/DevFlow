<?php

namespace App\Modules\Ai\Services;

use Illuminate\Support\Facades\Cache;

/**
 * Rolling failure-rate counter, cache-backed per docs/08-ai-architecture.md
 * §5. After `failure_threshold` consecutive failures within `window_seconds`,
 * the service short-circuits to "unavailable" without calling the provider,
 * avoiding pile-up of slow failing requests. A single success resets it.
 */
class AiCircuitBreaker
{
    private const CACHE_KEY = 'ai_circuit_breaker:failures';

    private const OPEN_KEY = 'ai_circuit_breaker:open_until';

    public function isOpen(): bool
    {
        $openUntil = Cache::get(self::OPEN_KEY);

        return $openUntil !== null && now()->timestamp < $openUntil;
    }

    public function recordSuccess(): void
    {
        Cache::forget(self::CACHE_KEY);
        Cache::forget(self::OPEN_KEY);
    }

    public function recordFailure(): void
    {
        $threshold = config('ai.circuit_breaker.failure_threshold');
        $window = config('ai.circuit_breaker.window_seconds');
        $cooldown = config('ai.circuit_breaker.cooldown_seconds');

        $failures = (int) Cache::get(self::CACHE_KEY, 0) + 1;
        Cache::put(self::CACHE_KEY, $failures, $window);

        if ($failures >= $threshold) {
            Cache::put(self::OPEN_KEY, now()->addSeconds($cooldown)->timestamp, $cooldown);
        }
    }
}
