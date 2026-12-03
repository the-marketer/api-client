<?php

declare(strict_types=1);

namespace TheMarketer\ApiClient\Exception;

/**
 * Thrown when the platform does not know the order (404 from `POST /update_order_status`).
 */
class OrderNotFoundException extends NotFoundException
{
    protected static function defaultMessage(): string
    {
        return 'Order not found';
    }
}
