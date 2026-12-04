<?php

declare(strict_types=1);

namespace TheMarketer\ApiClient\Gateways;

use TheMarketer\ApiClient\Exception\NotFoundException;

/**
 * The REST gateway for the new-route classes (e.g. `AccountApi`): a 404 is a plain {@see NotFoundException} instead
 * of the 0.1.x `CustomerNotFoundException`. The target behaviour for every class in a future major version, when this
 * extension can be dropped.
 */
final class GenericNotFoundApiGateway extends ApiGateway
{
    protected function notFoundException(string $message): NotFoundException
    {
        return new NotFoundException($message);
    }
}
