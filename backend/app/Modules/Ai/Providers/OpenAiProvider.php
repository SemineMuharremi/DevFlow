<?php

namespace App\Modules\Ai\Providers;

use App\Modules\Ai\Contracts\AiProvider;
use App\Modules\Ai\DTOs\AiPrompt;
use App\Modules\Ai\DTOs\AiProviderResponse;
use Illuminate\Support\Facades\Http;
use Throwable;

class OpenAiProvider implements AiProvider
{
    public function __construct(
        private string $apiKey,
        private string $model,
        private string $baseUrl,
    ) {}

    public function generate(AiPrompt $prompt, int $timeoutSeconds): AiProviderResponse
    {
        $start = microtime(true);

        try {
            $response = Http::withToken($this->apiKey)
                ->timeout($timeoutSeconds)
                ->post("{$this->baseUrl}/chat/completions", [
                    'model' => $this->model,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => $prompt->instructions."\n\nRespond with JSON matching: {$prompt->responseSchemaDescription}"],
                        ['role' => 'user', 'content' => json_encode($prompt->context)],
                    ],
                ]);

            $latency = (int) ((microtime(true) - $start) * 1000);

            if ($response->failed()) {
                return AiProviderResponse::failure("Provider returned HTTP {$response->status()}.", $latency);
            }

            $content = $response->json('choices.0.message.content');

            if ($content === null) {
                return AiProviderResponse::failure('Provider response was missing the expected content.', $latency);
            }

            return AiProviderResponse::success($content, $latency);
        } catch (Throwable $e) {
            $latency = (int) ((microtime(true) - $start) * 1000);

            return AiProviderResponse::failure($e->getMessage(), $latency);
        }
    }

    public function name(): string
    {
        return 'openai';
    }
}
