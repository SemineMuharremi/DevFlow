<?php

namespace App\Modules\Ai\Providers;

use App\Modules\Ai\Contracts\AiProvider;
use App\Modules\Ai\DTOs\AiPrompt;
use App\Modules\Ai\DTOs\AiProviderResponse;

/**
 * Bound when no provider is configured (AI_PROVIDER unset/"null" or no API
 * key). The app must boot and function with AI disabled (NFR-3 /
 * docs/08-ai-architecture.md §5 "No API key configured") — this provider
 * makes that the default behavior rather than a special case to remember.
 */
class NullAiProvider implements AiProvider
{
    public function generate(AiPrompt $prompt, int $timeoutSeconds): AiProviderResponse
    {
        return AiProviderResponse::failure('No AI provider is configured.', 0);
    }

    public function name(): string
    {
        return 'null';
    }
}
