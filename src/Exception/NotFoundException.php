<?php

declare(strict_types=1);

namespace TheMarketer\ApiClient\Exception;

use RuntimeException;
use Throwable;

/**
 * Thrown when the API responds with 404, whatever was not found (a customer, a subscriber, an order, …);
 * the message is the platform's (e.g. `Order not found.`).
 */
class NotFoundException extends RuntimeException
{
    public function __construct(
        string $message = '',
        int $code = 404,
        ?Throwable $previous = null,
    )
    {
        parent::__construct($message !== '' ? $message : 'Not found', $code, $previous);
    }
}
