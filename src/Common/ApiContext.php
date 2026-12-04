<?php

declare(strict_types=1);

namespace TheMarketer\ApiClient\Common;

use GuzzleHttp\Client as GuzzleClient;
use TheMarketer\ApiClient\Gateways\AbstractGateway;
use TheMarketer\ApiClient\Exception\CustomerNotFoundException;
use TheMarketer\ApiClient\Exception\NotFoundException;
use TheMarketer\ApiClient\Gateways\ApiGateway;
use TheMarketer\ApiClient\Gateways\GenericNotFoundApiGateway;
use TheMarketer\ApiClient\Gateways\TrackingGateway;

/**
 * Extension point: pass your own Guzzle client as `$httpClient` to control timeouts, retries and
 * proxies, or to answer with a `MockHandler` in tests. It replaces the default client, so it also
 * replaces the default retry handler.
 *
 * @property-read ApiGateway $rest
 * @property-read TrackingGateway $tracking
 */
class ApiContext
{
    private array $gateways = [];

    private bool $genericNotFound = false;

    public function __construct(
        public readonly Config $config,
        private readonly int $maxRetryAttempts = 1,
        private readonly ?GuzzleClient $httpClient = null,
    ) {}

    public function __get(string $name): AbstractGateway
    {
        return $this->gateways[$name] ??= match($name) {
            'rest'     => $this->genericNotFound
                ? new GenericNotFoundApiGateway($this->config, $this->maxRetryAttempts, $this->httpClient)
                : new ApiGateway($this->config, $this->maxRetryAttempts, $this->httpClient),
            'tracking' => new TrackingGateway($this->config, $this->maxRetryAttempts, $this->httpClient),
            default    => throw new \InvalidArgumentException("Unknown gateway: $name"),
        };
    }

    /**
     * A copy of this context whose `rest` gateway throws a plain {@see NotFoundException} on 404 instead of
     * {@see CustomerNotFoundException}. New-route classes (e.g. `AccountApi`) build it in their constructor;
     * this context, shared by the other Api classes, is not changed.
     */
    public function withGenericNotFound(): static
    {
        $context = clone $this;
        $context->genericNotFound = true;
        $context->gateways = [];

        return $context;
    }

    public function tracking(): TrackingGateway
    {
        return $this->gateways['tracking'] ??= new TrackingGateway($this->config, $this->maxRetryAttempts, $this->httpClient);
    }
}
