<?php

declare(strict_types=1);

namespace TheMarketer\ApiClient\Exception;

use RuntimeException;
use Throwable;

/**
 * Thrown when the API responds with 404, whatever was not found; the message is the platform's.
 *
 * Methods added in 0.2.0 throw this class itself. Methods that already existed in 0.1.x keep throwing
 * {@see CustomerNotFoundException} (a subclass), so existing catch blocks keep working. Catch this class to handle
 * a 404 from any method.
 */
class NotFoundException extends RuntimeException
{
    public function __construct(
        string $message = '',
        int $code = 404,
        ?Throwable $previous = null,
    )
    {
        parent::__construct($message !== '' ? $message : static::defaultMessage(), $code, $previous);
    }

    protected static function defaultMessage(): string
    {
        return 'Not found';
    }
}
