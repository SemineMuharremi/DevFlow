# 08 — AI Architecture

## 1. Goals

AI is an assistive layer, not a data-of-record system. Every AI feature produces a **suggestion** that a human reviews before it affects core tables (FR-29). The app must be fully functional with AI disabled/unreachable (NFR-3).

## 2. Provider-independent service layer

```
Ai\Contracts\AiProvider            // interface: generate(AiPrompt $prompt): AiProviderResponse
Ai\Providers\OpenAiProvider        // implements AiProvider
Ai\Providers\NullAiProvider        // implements AiProvider, used when no provider is configured
Ai\Services\AiAssistantService     // the only class the rest of the app talks to
```

- `AiAssistantService` is bound to a concrete `AiProvider` via a Laravel service provider, selected by `config('ai.default_provider')` (env-driven). Swapping providers is a config change, not a code change — this is the entire point of the abstraction, and is what "never hardcode API keys" and "provider-independent" in the requirements mean concretely.
- Each AI *feature* (describe task, breakdown subtasks, summarize progress, risk flags, priority suggestion) is its own method on `AiAssistantService`, which: (1) builds a structured prompt from real DB context (never free-text injection of raw user content without escaping/boundary markers — prompt-injection hygiene), (2) calls the bound provider, (3) validates the response (§4), (4) logs to `ai_requests` (provider, latency, status), (5) returns a typed DTO — never a raw provider payload — to the controller.

## 3. Sync vs. async per feature

> **Implementation note:** this table is the original plan. In v1 all AI features run synchronously; see [12-decisions-and-risks.md](12-decisions-and-risks.md) (Phase 2 completion notes) for why.

| Feature | Mode | Why |
|---|---|---|
| Generate/expand description | Sync (inline request, short timeout e.g. 8s) | Single-issue, user is actively waiting in a form |
| Suggest priority | Sync | Small, fast prompt |
| Breakdown subtasks | Sync, with async fallback for large issues | Usually fast; queue only if context is large |
| Project progress summary | Async (queued `SummarizeProjectJob`, poll `GET /ai/requests/{id}`) | Larger context (many issues), can tolerate latency, must not block page render |
| Risk/delay flags | Async, and also run on a schedule (nightly job) | Cross-issue analysis, naturally a background concern; a scheduled run means the dashboard doesn't recompute live on every page load |

## 4. Output validation (the core trust boundary)

AI responses are **never** trusted as-is:
1. Provider is instructed to return a strict JSON schema per feature (e.g. subtask breakdown → `{"subtasks": [{"title": string, "description": string}]}`).
2. The response is parsed and validated against that schema server-side (a simple schema validator — e.g. `justinrainbow/json-schema` or hand-written assertion). Malformed JSON or schema mismatch → `status = invalid_response` in `ai_requests`, feature returns a user-facing "AI couldn't produce a usable suggestion, try again" error — never a 500, never partially-applied data.
3. Validated output is sanitized the same way any user content would be before rendering (markdown sanitization, per [07-security.md](07-security.md)) — an AI response is untrusted input, exactly like a form submission, including as a prompt-injection vector if it ever echoes back content that gets rendered as HTML.
4. Validated output is returned to the client as a **suggestion payload**, not written to `issues`/`comments` etc. A separate, explicit, human-initiated request (e.g. `PATCH` to apply a suggested description) performs the actual write, going through the normal Form Request + Policy + Action path like any other mutation. This is why AI Assistant has no write access to other modules' tables in [03-architecture.md](03-architecture.md) §2 — it structurally cannot bypass normal authorization.

## 5. Failure handling

| Failure | Handling |
|---|---|
| Provider timeout | Configurable per-feature timeout (shorter for sync features); on timeout, return `503`-equivalent app error with `code: ai_unavailable`; frontend shows "AI assistant is temporarily unavailable" and the rest of the UI is unaffected. |
| Provider rate limit (429 from provider) | Caught, logged as `status=failed`, exponential backoff only for the async/queued jobs (max 3 attempts); sync features fail fast to the user rather than making them wait through retries. |
| Invalid/malformed response | `status=invalid_response`, no retry (retrying a bad prompt rarely helps and burns quota) — surfaced to user as a soft failure. |
| Provider outage (circuit breaker) | A rolling failure-rate counter (cache-backed, Redis) flips the service into a "degraded" state after N consecutive failures within a window; while degraded, AI endpoints short-circuit to the unavailable response without calling the provider at all, avoiding pile-up of slow failing requests. Auto-resets after a cooldown + a successful probe. |
| No API key configured | Treated the same as "unavailable" — the app must boot and function with `AI_PROVIDER_API_KEY` unset (local dev without AI configured should not crash). |

## 6. Why this design and not simpler alternatives

- A thinner design (call the provider directly from a controller) was rejected: it would make provider failure handling, output validation, and logging ad-hoc per endpoint instead of centralized, and would make swapping providers touch every call site — directly against the "provider-independent service layer" requirement.
- A heavier design (generic agent/tool-calling framework, vector DB for RAG over issues) was rejected for v1 as overengineering: none of the five required features need retrieval beyond "this issue/project's own rows passed directly into the prompt." Revisit only if a feature genuinely needs cross-project semantic search.
