<?php

namespace App\Support\Http\Responses;

use App\Modules\Ai\Exceptions\AiInvalidResponseException;
use App\Modules\Ai\Exceptions\AiUnavailableException;
use App\Support\Exceptions\TenantContextException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Translates any exception reaching the API boundary into the project's
 * standard JSON error envelope: {"message", "errors"?, "code"}.
 */
class ApiExceptionRenderer
{
    public static function render(Throwable $e, Request $request): JsonResponse
    {
        if ($e instanceof ValidationException) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
                'code' => 'validation_error',
            ], 422);
        }

        if ($e instanceof AiUnavailableException) {
            return response()->json([
                'message' => 'AI assistant is temporarily unavailable.',
                'code' => 'ai_unavailable',
            ], 503);
        }

        if ($e instanceof AiInvalidResponseException) {
            return response()->json([
                'message' => "AI couldn't produce a usable suggestion, try again.",
                'code' => 'ai_invalid_response',
            ], 422);
        }

        if ($e instanceof TenantContextException) {
            return response()->json([
                'message' => $e->getMessage(),
                'code' => 'organization_context_required',
            ], 409);
        }

        if ($e instanceof AuthenticationException) {
            return response()->json([
                'message' => 'Unauthenticated.',
                'code' => 'unauthenticated',
            ], 401);
        }

        if ($e instanceof AuthorizationException) {
            return response()->json([
                'message' => $e->getMessage() ?: 'This action is unauthorized.',
                'code' => 'forbidden',
            ], 403);
        }

        if ($e instanceof ModelNotFoundException || $e instanceof NotFoundHttpException) {
            return response()->json([
                'message' => 'The requested resource was not found.',
                'code' => 'not_found',
            ], 404);
        }

        if ($e instanceof HttpExceptionInterface) {
            $status = $e->getStatusCode();

            return response()->json([
                'message' => $e->getMessage() ?: 'An error occurred.',
                'code' => self::codeForStatus($status),
            ], $status);
        }

        report($e);

        return response()->json([
            'message' => config('app.debug')
                ? $e->getMessage()
                : 'An unexpected error occurred.',
            'code' => 'server_error',
        ], 500);
    }

    private static function codeForStatus(int $status): string
    {
        return match ($status) {
            429 => 'too_many_requests',
            409 => 'conflict',
            default => 'http_error',
        };
    }
}
