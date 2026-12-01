<?php

namespace App\Modules\Ai\Exceptions;

use RuntimeException;

/** The provider replied, but its output didn't match the required schema — never partially-applied data. */
class AiInvalidResponseException extends RuntimeException
{
}
