<?php

declare(strict_types=1);

namespace TheMarketer\ApiClient\Exception;

/**
 * @deprecated since 0.2.0, no longer thrown: a 404 is a {@see NotFoundException}.
 */
class CustomerNotFoundException extends NotFoundException
{
}
