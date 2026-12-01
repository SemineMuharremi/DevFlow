<?php

namespace App\Modules\Ai\DTOs;

/**
 * A structured prompt built from real DB context — never raw user content
 * spliced directly into the instruction string (prompt-injection hygiene,
 * docs/08-ai-architecture.md §2). $context values are passed to the
 * provider as clearly-delimited data, not instructions.
 */
class AiPrompt
{
    public function __construct(
        public string $feature,
        public string $instructions,
        public array $context,
        public string $responseSchemaDescription,
    ) {}
}
