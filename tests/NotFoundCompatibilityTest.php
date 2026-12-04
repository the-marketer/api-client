<?php

declare(strict_types=1);

namespace Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use NotificationService\Sdk\Internal\AccountApi;
use NotificationService\Sdk\Internal\EventsApi;
use NotificationService\Sdk\Internal\OrdersApi;
use NotificationService\Sdk\Internal\SubscribersApi;
use PHPUnit\Framework\Attributes\DataProvider;
use TheMarketer\ApiClient\Common\ApiContext;
use TheMarketer\ApiClient\Common\Config;
use TheMarketer\ApiClient\Exception\CustomerNotFoundException;
use TheMarketer\ApiClient\Exception\NotFoundException;

/**
 * A 404 from the Api classes that existed in 0.1.x, including methods added to them since, is still a
 * {@see CustomerNotFoundException} (no breaking change for existing catch blocks); a 404 from a new-route class
 * ({@see AccountApi}) is a plain {@see NotFoundException}.
 */
final class NotFoundCompatibilityTest extends TestCase
{
    private const TRACKING = [
        'did' => 'd', 'event' => 'e', 'url' => 'https://example.com/',
        'http_user_agent' => 'UA', 'remote_addr' => '203.0.113.1',
    ];

    private const ORDER = [
        'number' => 1001, 'firstname' => 'Ana', 'lastname' => 'Ion', 'email_address' => 'buyer@example.com',
        'discount_value' => 0, 'shipping' => 5, 'tax' => 0, 'total_value' => 100,
        'products' => [['product_id' => 1, 'price' => 10, 'quantity' => 1]],
    ];

    private const WEBHOOK = [
        'event_type' => 'contact_subscribed', 'destination_url' => 'https://hooks.example.com/x', 'json' => '{}',
    ];

    /**
     * @return iterable<string, array{0: class-string, 1: \Closure(object): mixed}>
     */
    public static function oldClassMethods(): iterable
    {
        yield 'SubscribersApi::statusSubscriber' => [SubscribersApi::class, fn (SubscribersApi $a) => $a->statusSubscriber('a@example.com')];
        yield 'SubscribersApi::subscribersEvolution' => [SubscribersApi::class, fn (SubscribersApi $a) => $a->subscribersEvolution()];
        yield 'OrdersApi::updateOrderStatus' => [OrdersApi::class, fn (OrdersApi $a) => $a->updateOrderStatus('NOPE-1', 'shipped')];
        yield 'EventsApi::viewHomepage' => [EventsApi::class, fn (EventsApi $a) => $a->viewHomepage(self::TRACKING)];
        yield 'SubscribersApi::contacts' => [SubscribersApi::class, fn (SubscribersApi $a) => $a->contacts()];
        yield 'SubscribersApi::audienceStatistics' => [SubscribersApi::class, fn (SubscribersApi $a) => $a->audienceStatistics()];
        yield 'SubscribersApi::smsConsent' => [SubscribersApi::class, fn (SubscribersApi $a) => $a->smsConsent('+40700000001', 'subscribed')];
        yield 'EventsApi::viewCategory' => [EventsApi::class, fn (EventsApi $a) => $a->viewCategory(self::TRACKING + ['category' => 'Men|Shoes'])];
        yield 'EventsApi::genericPageView' => [EventsApi::class, fn (EventsApi $a) => $a->genericPageView(self::TRACKING)];
        yield 'EventsApi::order' => [EventsApi::class, fn (EventsApi $a) => $a->order(self::TRACKING + self::ORDER)];
    }

    /**
     * @return iterable<string, array{0: class-string, 1: \Closure(object): mixed}>
     */
    public static function newRouteClassMethods(): iterable
    {
        yield 'AccountApi::account' => [AccountApi::class, fn (AccountApi $a) => $a->account()];
        yield 'AccountApi::allowedDomains' => [AccountApi::class, fn (AccountApi $a) => $a->allowedDomains()];
        yield 'AccountApi::addAllowedDomain' => [AccountApi::class, fn (AccountApi $a) => $a->addAllowedDomain('shop.ro')];
        yield 'AccountApi::deleteAllowedDomain' => [AccountApi::class, fn (AccountApi $a) => $a->deleteAllowedDomain('shop.ro')];
        yield 'AccountApi::accountReputation' => [AccountApi::class, fn (AccountApi $a) => $a->accountReputation()];
        yield 'AccountApi::productHealth' => [AccountApi::class, fn (AccountApi $a) => $a->productHealth()];
        yield 'AccountApi::emailSettings' => [AccountApi::class, fn (AccountApi $a) => $a->emailSettings()];
        yield 'AccountApi::validateDomain' => [AccountApi::class, fn (AccountApi $a) => $a->validateDomain()];
        yield 'AccountApi::upsertShopifyWebhooks' => [AccountApi::class, fn (AccountApi $a) => $a->upsertShopifyWebhooks('token', [self::WEBHOOK])];
        yield 'AccountApi::deleteShopifyWebhooks' => [AccountApi::class, fn (AccountApi $a) => $a->deleteShopifyWebhooks([self::WEBHOOK])];
    }

    #[DataProvider('oldClassMethods')]
    public function testA404FromAnOldClassIsStillACustomerNotFoundException(string $apiClass, \Closure $call): void
    {
        $e = $this->notFoundFrom($apiClass, $call);

        $this->assertInstanceOf(CustomerNotFoundException::class, $e);
    }

    #[DataProvider('newRouteClassMethods')]
    public function testA404FromANewRouteClassIsAPlainNotFoundException(string $apiClass, \Closure $call): void
    {
        $e = $this->notFoundFrom($apiClass, $call);

        $this->assertSame(NotFoundException::class, $e::class);
    }

    public function testANewRouteClassDoesNotChangeTheSharedContext(): void
    {
        $handler = new MockHandler([$this->notFound(), $this->notFound()]);
        $context = new ApiContext(
            new Config(self::MOCK_DOMAIN, self::MOCK_API_KEY, self::MOCK_BASE_URL),
            0,
            new Client(['handler' => $handler]),
        );
        $subscribers = new SubscribersApi($context);
        $account = new AccountApi($context);

        try {
            $account->account();
            $this->fail('A 404 must throw.');
        } catch (NotFoundException $e) {
            $this->assertSame(NotFoundException::class, $e::class);
        }

        $this->expectException(CustomerNotFoundException::class);
        $subscribers->statusSubscriber('a@example.com');
    }

    /**
     * @param class-string $apiClass
     */
    private function notFoundFrom(string $apiClass, \Closure $call): NotFoundException
    {
        [$api] = $this->createApiWithMock($apiClass, $this->notFound());

        try {
            $call($api);
        } catch (NotFoundException $e) {
            $this->assertSame('Not here.', $e->getMessage());
            $this->assertSame(404, $e->getCode());

            return $e;
        }

        $this->fail('A 404 must throw.');
    }

    private function notFound(): Response
    {
        return new Response(404, ['Content-Type' => 'application/json'], '{"message":"Not here."}');
    }
}
