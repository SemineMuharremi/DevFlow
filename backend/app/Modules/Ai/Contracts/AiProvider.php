<?php

namespace App\Modules\Ai\Contracts;

use App\Modules\Ai\DTOs\AiPrompt;
use App\Modules\Ai\DTOs\AiProviderResponse;

interface AiProvider
{
    public function generate(AiPrompt $prompt, int $timeoutSeconds): AiProviderResponse;

    public function name(): string;
}
