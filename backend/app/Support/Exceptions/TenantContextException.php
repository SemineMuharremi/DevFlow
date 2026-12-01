<?php

namespace App\Support\Exceptions;

use RuntimeException;

/**
 * Thrown when a request to a tenant-scoped endpoint lacks a valid,
 * validated active-organization context (missing header, or the
 * authenticated user is not a member of the requested organization).
 */
class TenantContextException extends RuntimeException
{
    public static function missing(): self
    {
        return new self('An active organization context is required for this request.');
    }

    public static function notAMember(): self
    {
        return new self('You are not a member of the requested organization.');
    }
}
