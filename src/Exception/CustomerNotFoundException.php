<?php

declare(strict_types=1);

namespace TheMarketer\ApiClient\Exception;

/**
 * Thrown when the API responds with 404 for a subscriber/customer lookup (e.g. status_subscriber).
 * Also the default for a 404 from any endpoint that has no more specific {@see NotFoundException}.
 */
class CustomerNotFoundException extends NotFoundException
{
    protected static function defaultMessage(): string
    {
        return 'Customer not found';
    }
}
