<?php

namespace App\Modules\Ai\Services;

use App\Models\User;
use App\Modules\Ai\Contracts\AiProvider;
use App\Modules\Ai\DTOs\AiPrompt;
use App\Modules\Ai\Exceptions\AiInvalidResponseException;
use App\Modules\Ai\Exceptions\AiUnavailableException;
use App\Modules\Ai\Models\AiRequest;
use App\Modules\Issues\Models\Issue;
use App\Modules\Projects\Models\Project;
use Closure;

/**
 * The only class the rest of the app talks to for AI features
 * (docs/08-ai-architecture.md §2). Every feature method below: builds a
 * prompt from real DB context, calls the bound provider, validates the
 * response against a strict schema, logs to ai_requests, and returns a
 * plain array suggestion payload — never a raw provider payload, and never
 * a write to any other module's tables (§4).
 */
class AiAssistantService
{
    public function __construct(
        private AiProvider $provider,
        private AiCircuitBreaker $circuitBreaker,
    ) {}

    public function generateDescription(Issue $issue, User $user): array
    {
        $prompt = new AiPrompt(
            feature: 'generate_description',
            instructions: 'You write a clear, concise engineering task description from a short title. Return JSON only.',
            context: ['title' => $issue->title, 'type' => $issue->type],
            responseSchemaDescription: '{"description": string}',
        );

        return $this->run($issue->organization_id, $user, $prompt, timeoutSeconds: config('ai.timeouts.sync'), validator: function (array $data) {
            if (! isset($data['description']) || ! is_string($data['description'])) {
                throw new AiInvalidResponseException('Expected a "description" string.');
            }

            return ['description' => $data['description']];
        });
    }

    public function suggestPriority(Issue $issue, array $availablePriorities, User $user): array
    {
        $prompt = new AiPrompt(
            feature: 'suggest_priority',
            instructions: 'Given an issue title/description and the list of available priority names, suggest the single best-matching priority name from the provided list only. Return JSON only.',
            context: [
                'title' => $issue->title,
                'description' => $issue->description,
                'available_priorities' => $availablePriorities,
            ],
            responseSchemaDescription: '{"priority": string}',
        );

        return $this->run($issue->organization_id, $user, $prompt, timeoutSeconds: config('ai.timeouts.sync'), validator: function (array $data) use ($availablePriorities) {
            if (! isset($data['priority']) || ! in_array($data['priority'], $availablePriorities, true)) {
                throw new AiInvalidResponseException('Expected "priority" to be one of the available priority names.');
            }

            return ['priority' => $data['priority']];
        });
    }

    public function breakdownSubtasks(Issue $issue, User $user): array
    {
        $prompt = new AiPrompt(
            feature: 'breakdown_subtasks',
            instructions: 'Break this issue down into 3-7 concrete subtasks. Return JSON only.',
            context: ['title' => $issue->title, 'description' => $issue->description],
            responseSchemaDescription: '{"subtasks": [{"title": string, "description": string}]}',
        );

        return $this->run($issue->organization_id, $user, $prompt, timeoutSeconds: config('ai.timeouts.sync'), validator: function (array $data) {
            if (! isset($data['subtasks']) || ! is_array($data['subtasks'])) {
                throw new AiInvalidResponseException('Expected a "subtasks" array.');
            }

            foreach ($data['subtasks'] as $subtask) {
                if (! is_array($subtask) || ! isset($subtask['title']) || ! is_string($subtask['title'])) {
                    throw new AiInvalidResponseException('Each subtask must have a "title" string.');
                }
            }

            return ['subtasks' => $data['subtasks']];
        });
    }

    public function summarizeProject(Project $project, array $issuesSnapshot, User $user): array
    {
        $prompt = new AiPrompt(
            feature: 'project_summary',
            instructions: 'Summarize this project\'s progress in 2-4 sentences based on the issue counts by status. Return JSON only.',
            context: ['project_name' => $project->name, 'issues_by_status' => $issuesSnapshot],
            responseSchemaDescription: '{"summary": string}',
        );

        return $this->run($project->organization_id, $user, $prompt, timeoutSeconds: config('ai.timeouts.async'), validator: function (array $data) {
            if (! isset($data['summary']) || ! is_string($data['summary'])) {
                throw new AiInvalidResponseException('Expected a "summary" string.');
            }

            return ['summary' => $data['summary']];
        });
    }

    public function riskFlags(Project $project, array $overdueAndStaleIssues, User $user): array
    {
        $prompt = new AiPrompt(
            feature: 'risk_flags',
            instructions: 'Given a list of overdue/stale issues, flag the ones most at risk of delaying the project and say why. Return JSON only.',
            context: ['project_name' => $project->name, 'issues' => $overdueAndStaleIssues],
            responseSchemaDescription: '{"risks": [{"issue_id": number, "reason": string}]}',
        );

        return $this->run($project->organization_id, $user, $prompt, timeoutSeconds: config('ai.timeouts.async'), validator: function (array $data) {
            if (! isset($data['risks']) || ! is_array($data['risks'])) {
                throw new AiInvalidResponseException('Expected a "risks" array.');
            }

            return ['risks' => $data['risks']];
        });
    }

    private function run(int $organizationId, User $user, AiPrompt $prompt, int $timeoutSeconds, Closure $validator): array
    {
        if ($this->circuitBreaker->isOpen()) {
            $this->log($organizationId, $user, $prompt, 'failed', null, 'Circuit breaker open.', 0);

            throw AiUnavailableException::noProviderOrDegraded('AI provider is temporarily degraded.');
        }

        $response = $this->provider->generate($prompt, $timeoutSeconds);

        if (! $response->successful) {
            $this->circuitBreaker->recordFailure();
            $this->log($organizationId, $user, $prompt, 'failed', null, $response->errorMessage, $response->latencyMs);

            throw AiUnavailableException::noProviderOrDegraded($response->errorMessage ?? 'AI provider failed.');
        }

        $decoded = json_decode($response->rawContent, true);

        if (! is_array($decoded)) {
            $this->circuitBreaker->recordFailure();
            $this->log($organizationId, $user, $prompt, 'invalid_response', null, 'Response was not valid JSON.', $response->latencyMs);

            throw new AiInvalidResponseException('Response was not valid JSON.');
        }

        try {
            $validated = $validator($decoded);
        } catch (AiInvalidResponseException $e) {
            $this->log($organizationId, $user, $prompt, 'invalid_response', $decoded, $e->getMessage(), $response->latencyMs);

            throw $e;
        }

        $this->circuitBreaker->recordSuccess();
        $this->log($organizationId, $user, $prompt, 'succeeded', $validated, null, $response->latencyMs);

        return $validated;
    }

    private function log(int $organizationId, User $user, AiPrompt $prompt, string $status, ?array $output, ?string $error, int $latencyMs): void
    {
        AiRequest::create([
            'organization_id' => $organizationId,
            'user_id' => $user->id,
            'feature' => $prompt->feature,
            'provider' => $this->provider->name(),
            'input_context' => $prompt->context,
            'output' => $output,
            'status' => $status,
            'error' => $error,
            'latency_ms' => $latencyMs,
        ]);
    }
}
