<?php

declare(strict_types=1);

namespace TheMarketer\ApiClient\Exception;

use RuntimeException;
use Throwable;

/**
 * Base for every 404 the client throws. Catch it to handle any "not found" answer; catch a subclass
 * ({@see CustomerNotFoundException}, {@see OrderNotFoundException}) to handle one kind.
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
