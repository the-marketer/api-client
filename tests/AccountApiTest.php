<?php

declare(strict_types=1);

namespace Tests;

use GuzzleHttp\Psr7\Response;
use NotificationService\Sdk\Internal\AccountApi;
use NotificationService\Sdk\Internal\CampaignsApi;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\RequestInterface;
use TheMarketer\ApiClient\Common\Config;
use TheMarketer\ApiClient\DTO\Account\AllowedDomain;
use TheMarketer\ApiClient\Exception\ApiException;
use TheMarketer\ApiClient\Exception\UnauthorizedException;
use TheMarketer\ApiClient\Exception\ValidationException;

final class AccountApiTest extends TestCase
{
    /**
     * @return array{0: AccountApi, 1: \stdClass}
     */
    private function apiWithMockResponses(Response ...$responses): array
    {
        return $this->createApiWithMock(AccountApi::class, ...$responses);
    }

    private static function jsonResponse(mixed $body, int $status = 200): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'], json_encode($body, JSON_THROW_ON_ERROR));
    }

    /**
     * @return array<string, string>
     */
    private function queryOf(RequestInterface $request): array
    {
        parse_str($request->getUri()->getQuery(), $query);

        return $query;
    }

    /**
     * @return array<string, mixed>
     */
    private function bodyOf(RequestInterface $request): array
    {
        return json_decode((string) $request->getBody(), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * @return iterable<string, array{0: string, 1: string, 2: mixed}>
     */
    public static function getEndpoints(): iterable
    {
        yield 'account' => ['account', '/api/v1/account', [
            'id' => 'd1', 'name' => 'shop.ro', 'domain' => 'shop.ro',
            'plan' => ['name' => 'Starter', 'subscribers' => '1000'],
            'payment_status' => 'active', 'pay_yearly' => false, 'next_billing_date' => '2026-12-01',
            'pays_through_shopify' => true, 'campaigns_sent' => 3,
        ]];
        yield 'allowedDomains' => ['allowedDomains', '/api/v1/allowed_domains', ['shop.ro', 'www.shop.ro']];
        yield 'accountReputation' => ['accountReputation', '/api/v1/dashboard/account-reputation', [
            'reputation' => '100', 'reputation_color' => '#09B66D', 'blocked' => false,
        ]];
        yield 'productHealth' => ['productHealth', '/api/v1/dashboard/product-health', [
            'all' => 10, 'in_stock' => 8, 'without_image' => 1, 'broken_links' => 0, 'price_issues' => 2,
        ]];
    }

    #[DataProvider('getEndpoints')]
    public function testGetEndpointsSendGetWithAuthOnly(string $method, string $path, mixed $answer): void
    {
        [$api, $container] = $this->apiWithMockResponses(self::jsonResponse($answer));

        $this->assertSame($answer, $api->{$method}());

        $request = $this->lastRequest($container);
        $this->assertSame('GET', $request->getMethod());
        $this->assertSame($path, $request->getUri()->getPath());
        $this->assertSame(['k' => self::MOCK_API_KEY, 'u' => self::MOCK_DOMAIN], $this->queryOf($request));
        $this->assertSame('', (string) $request->getBody());
    }

    public function testAddAllowedDomainPostsTheDomainAsGiven(): void
    {
        $answer = ['result' => true, 'domains' => ['shop.ro']];
        [$api, $container] = $this->apiWithMockResponses(self::jsonResponse($answer));

        $this->assertSame($answer, $api->addAllowedDomain('https://Shop.ro/path'));

        $request = $this->lastRequest($container);
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame('/api/v1/allowed_domains', $request->getUri()->getPath());
        $this->assertSame(['domain' => 'https://Shop.ro/path'], $this->bodyOf($request));
    }

    public function testDeleteAllowedDomainPostsToDeletePath(): void
    {
        $answer = ['result' => true, 'domains' => []];
        [$api, $container] = $this->apiWithMockResponses(self::jsonResponse($answer));

        $this->assertSame($answer, $api->deleteAllowedDomain('shop.ro'));

        $request = $this->lastRequest($container);
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame('/api/v1/allowed_domains/delete', $request->getUri()->getPath());
        $this->assertSame(['domain' => 'shop.ro'], $this->bodyOf($request));
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function invalidHosts(): iterable
    {
        yield 'no dot' => ['localhost'];
        yield 'blank' => ['   '];
        yield 'invalid characters' => ['shop_ro!.com'];
        yield 'too long' => [str_repeat('a', 250) . '.com'];
        yield 'scheme only' => ['https://'];
    }

    #[DataProvider('invalidHosts')]
    public function testAllowedDomainRejectsWhatThePlatformRejects(string $domain): void
    {
        [$api, $container] = $this->apiWithMockResponses();

        try {
            $api->addAllowedDomain($domain);
            $this->fail('An invalid host must throw.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('domain', $e->getMessage());
        }

        try {
            $api->deleteAllowedDomain($domain);
            $this->fail('An invalid host must throw.');
        } catch (ValidationException) {
        }

        $this->assertSame([], $container->requests);
    }

    /**
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function normalisedHosts(): iterable
    {
        yield 'plain' => ['shop.ro', 'shop.ro'];
        yield 'www kept' => ['WWW.Shop.ro', 'www.shop.ro'];
        yield 'url with port and path' => ['https://user@shop.ro:8443/a?b=1', 'shop.ro'];
        yield 'trailing dot' => ['shop.ro.', 'shop.ro'];
        yield 'protocol-relative' => ['//shop.ro/x', 'shop.ro'];
    }

    #[DataProvider('normalisedHosts')]
    public function testNormalizeHostMatchesThePlatform(string $value, string $host): void
    {
        $this->assertSame($host, AllowedDomain::normalizeHost($value));
    }

    public function testEmailSettingsForTheMainDomainSendsNoDomain(): void
    {
        $answer = ['domain' => 'shop.ro', 'dns_routing' => 'legacy', 'dns' => [], 'validated' => true];
        [$api, $container] = $this->apiWithMockResponses(self::jsonResponse($answer));

        $this->assertSame($answer, $api->emailSettings());

        $request = $this->lastRequest($container);
        $this->assertSame('GET', $request->getMethod());
        $this->assertSame('/api/v1/settings/email', $request->getUri()->getPath());
        $this->assertArrayNotHasKey('domain', $this->queryOf($request));
    }

    public function testEmailSettingsForAnExtraSenderDomainSendsItsIndex(): void
    {
        [$api, $container] = $this->apiWithMockResponses(self::jsonResponse(['domain' => 'mail.shop.ro']));

        $api->emailSettings(0);

        $this->assertSame('0', $this->queryOf($this->lastRequest($container))['domain']);
    }

    public function testEmailSettingsRejectsNegativeIndex(): void
    {
        [$api] = $this->apiWithMockResponses();

        $this->expectException(ValidationException::class);

        $api->emailSettings(-1);
    }

    public function testEmailSettingsSurfacesTheTemporary503(): void
    {
        [$api] = $this->apiWithMockResponses(self::jsonResponse(['message' => 'DNS records are temporarily unavailable.'], 503));

        try {
            $api->emailSettings();
            $this->fail('A 503 must throw.');
        } catch (ApiException $e) {
            $this->assertSame(503, $e->getCode());
            $this->assertSame('DNS records are temporarily unavailable.', $e->getMessage());
        }
    }

    public function testValidateDomainIsTrueOnSuccess(): void
    {
        [$api, $container] = $this->apiWithMockResponses(new Response(200, [], 'true'));

        $this->assertTrue($api->validateDomain());

        $request = $this->lastRequest($container);
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame('/api/v1/validate-domain', $request->getUri()->getPath());
    }

    public function testValidateDomainIsFalseWhenThePlatformAnswers422(): void
    {
        [$api] = $this->apiWithMockResponses(self::jsonResponse(['message' => 'Domain cannot be validated'], 422));

        $this->assertFalse($api->validateDomain());
    }

    public function testValidateDomainThrowsOtherErrors(): void
    {
        [$api] = $this->apiWithMockResponses(self::jsonResponse(['message' => 'Unauthorized'], 401));

        $this->expectException(UnauthorizedException::class);

        $api->validateDomain();
    }

    public function testValidateDomainThrowsServerErrors(): void
    {
        [$api] = $this->apiWithMockResponses(new Response(500, [], 'boom'));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(500);

        $api->validateDomain();
    }

    public function testLatestCampaignCarriesIdAndType(): void
    {
        $answer = ['id' => '6650f0a1b2c3d4e5f6a7b8c9', 'type' => 'email', 'status' => 'sent', 'subject_line' => 'Spring'];
        [$api, $container] = $this->createApiWithMock(CampaignsApi::class, self::jsonResponse($answer));

        $result = $api->getLatestCampaign();

        $this->assertSame('6650f0a1b2c3d4e5f6a7b8c9', $result['id']);
        $this->assertSame('email', $result['type']);
        $this->assertSame('/api/v1/get-latest-campaign', $this->lastRequest($container)->getUri()->getPath());
    }

    /**
     * @return list<array<string, string>>
     */
    private static function sampleWebhooks(string $scheme = 'https'): array
    {
        return [
            [
                'event_type' => 'contact_subscribed',
                'destination_url' => $scheme . '://hooks.example/tm/subscribed',
                'json' => '{"email":"{{client_email}}","phone":"{{client_phone}}"}',
            ],
            [
                'event_type' => 'contact_unsubscribed',
                'destination_url' => $scheme . '://hooks.example/tm/unsubscribed',
                'json' => '{"email":"{{client_email}}"}',
            ],
        ];
    }

    public function testUpsertWebhooksPostsTheContract(): void
    {
        $answer = ['result' => true, 'webhooks' => ['contact_subscribed' => 'created', 'contact_unsubscribed' => 'updated']];
        [$api, $container] = $this->apiWithMockResponses(self::jsonResponse($answer));

        $this->assertSame($answer, $api->upsertWebhooks(str_repeat('t', 64), self::sampleWebhooks()));

        $request = $this->lastRequest($container);
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame('/api/v1/shopify_webhooks', $request->getUri()->getPath());
        $this->assertSame(['k' => self::MOCK_API_KEY, 'u' => self::MOCK_DOMAIN], $this->queryOf($request));
        $this->assertSame([
            'action' => 'upsert',
            'token' => str_repeat('t', 64),
            'webhooks' => self::sampleWebhooks(),
        ], $this->bodyOf($request));
    }

    public function testDeleteWebhooksSendsNoTokenAndNoJson(): void
    {
        $answer = ['result' => true, 'webhooks' => ['contact_subscribed' => 'deleted', 'contact_unsubscribed' => 'missing']];
        [$api, $container] = $this->apiWithMockResponses(self::jsonResponse($answer));

        $this->assertSame($answer, $api->deleteWebhooks(self::sampleWebhooks()));

        $this->assertSame([
            'action' => 'delete',
            'webhooks' => array_map(
                static fn(array $w): array => ['event_type' => $w['event_type'], 'destination_url' => $w['destination_url']],
                self::sampleWebhooks(),
            ),
        ], $this->bodyOf($this->lastRequest($container)));
    }

    public function testDeleteWebhooksNeedsNoJson(): void
    {
        [$api, $container] = $this->apiWithMockResponses(self::jsonResponse(['result' => true, 'webhooks' => []]));

        $api->deleteWebhooks([['event_type' => 'contact_updated', 'destination_url' => 'https://c.example/x']]);

        $this->assertCount(1, $container->requests);
    }

    /**
     * @return iterable<string, array{0: string, 1: list<array<string, mixed>>, 2: string}>
     */
    public static function invalidUpserts(): iterable
    {
        $ok = self::sampleWebhooks();

        yield 'blank token' => ['  ', $ok, 'token is required on upsert.'];
        yield 'token too long' => [str_repeat('t', 256), $ok, 'token'];
        yield 'no webhooks' => ['tok', [], 'webhooks must not be empty.'];
        yield 'more than 20 webhooks' => ['tok', array_fill(0, 21, $ok[0]), 'webhooks must hold at most 20 items.'];
        yield 'http destination' => ['tok', self::sampleWebhooks('http'), 'destination_url must start with https://.'];
        yield 'missing json' => ['tok', [['event_type' => 'contact_subscribed', 'destination_url' => 'https://c.example/x']], 'json is required on upsert.'];
        yield 'json not an object' => ['tok', [['event_type' => 'contact_subscribed', 'destination_url' => 'https://c.example/x', 'json' => '["a"]']], 'json must be a valid JSON object.'];
        yield 'invalid json' => ['tok', [['event_type' => 'contact_subscribed', 'destination_url' => 'https://c.example/x', 'json' => '{email}']], 'json must be a valid JSON object.'];
        yield 'bad event type' => ['tok', [['event_type' => 'Contact Subscribed', 'destination_url' => 'https://c.example/x', 'json' => '{}']], 'event_type'];
        yield 'url too long' => ['tok', [['event_type' => 'contact_subscribed', 'destination_url' => 'https://c.example/' . str_repeat('a', 2048), 'json' => '{}']], 'destination_url'];
    }

    /**
     * @param list<array<string, mixed>> $webhooks
     */
    #[DataProvider('invalidUpserts')]
    public function testUpsertWebhooksRejectsWhatThePlatformRejects(string $token, array $webhooks, string $message): void
    {
        [$api, $container] = $this->apiWithMockResponses();

        try {
            $api->upsertWebhooks($token, $webhooks);
            $this->fail('An invalid upsert must throw.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString($message, $e->getMessage());
        }

        $this->assertSame([], $container->requests);
    }

    public function testUpsertWebhooksDropsUnknownItemKeys(): void
    {
        [$api, $container] = $this->apiWithMockResponses(self::jsonResponse(['result' => true, 'webhooks' => []]));

        $webhooks = self::sampleWebhooks();
        $webhooks[0]['method'] = 'GET';
        $api->upsertWebhooks('tok', $webhooks);

        $this->assertSame(self::sampleWebhooks(), $this->bodyOf($this->lastRequest($container))['webhooks']);
    }

    public function testDeleteWebhooksAlsoNeedsHttps(): void
    {
        [$api] = $this->apiWithMockResponses();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('destination_url must start with https://.');

        $api->deleteWebhooks(self::sampleWebhooks('http'));
    }

    public function testHttpDestinationsAreAllowedAgainstAPlainHttpPlatform(): void
    {
        [$api, $container] = $this->createApiWithMockUsingConfig(
            new Config(self::MOCK_DOMAIN, self::MOCK_API_KEY, 'http://sendm.test'),
            AccountApi::class,
            self::jsonResponse(['result' => true, 'webhooks' => ['contact_subscribed' => 'created']]),
        );

        $api->upsertWebhooks('tok', [self::sampleWebhooks('http')[0]]);

        $this->assertSame('http://sendm.test/api/v1/shopify_webhooks', (string) $this->lastRequest($container)->getUri()->withQuery(''));
    }

    public function testWebhooksSurfacesThePlatform422(): void
    {
        [$api] = $this->apiWithMockResponses(self::jsonResponse(
            ['result' => false, 'error' => 'The webhooks.0.destination_url must target a public URL.', 'message' => 'The webhooks.0.destination_url must target a public URL.'],
            422,
        ));

        try {
            $api->upsertWebhooks('tok', self::sampleWebhooks());
            $this->fail('A 422 must throw.');
        } catch (ApiException $e) {
            $this->assertSame(422, $e->getCode());
            $this->assertSame('The webhooks.0.destination_url must target a public URL.', $e->getMessage());
        }
    }
}
