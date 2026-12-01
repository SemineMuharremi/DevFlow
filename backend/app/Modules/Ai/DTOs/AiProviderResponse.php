<?php

namespace App\Modules\Ai\DTOs;

class AiProviderResponse
{
    private function __construct(
        public bool $successful,
        public ?string $rawContent,
        public ?string $errorMessage,
        public int $latencyMs,
    ) {}

    public static function success(string $rawContent, int $latencyMs): self
    {
        return new self(true, $rawContent, null, $latencyMs);
    }

    public static function failure(string $errorMessage, int $latencyMs): self
    {
        return new self(false, null, $errorMessage, $latencyMs);
    }
}
