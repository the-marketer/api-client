<?php

declare(strict_types=1);

namespace TheMarketer\ApiClient\Exception;

/**
 * Thrown when the API responds with 404 to a method of the Api classes that existed in 0.1.x (e.g. status_subscriber,
 * update_order_status), including methods later added to those classes, as it always was. New-route classes
 * (e.g. `AccountApi`) throw a plain {@see NotFoundException} instead.
 */
class CustomerNotFoundException extends NotFoundException
{
    protected static function defaultMessage(): string
    {
        return 'Customer not found';
    }
}
