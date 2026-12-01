<?php

namespace App\Modules\Ai\Exceptions;

use RuntimeException;

/**
 * Covers every "the AI feature cannot run right now" case per
 * docs/08-ai-architecture.md §5 — timeout, provider outage, circuit open,
 * or no provider configured. Never a 500; mapped to a 503-equivalent with
 * code "ai_unavailable" by ApiExceptionRenderer.
 */
class AiUnavailableException extends RuntimeException
{
    public static function noProviderOrDegraded(string $reason): self
    {
        return new self($reason);
    }
}
