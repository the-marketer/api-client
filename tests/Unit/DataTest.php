<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase as PHPUnitTestCase;
use TheMarketer\ApiClient\DTO\Campaigns\CampaignId;
use TheMarketer\ApiClient\DTO\Campaigns\CreateCampaignScheduling;
use TheMarketer\ApiClient\DTO\Credentials\CheckCredentials;
use TheMarketer\ApiClient\DTO\Orders\SaveOrderProductLine;

/**
 * Verifică comportamentul de bază al {@see \TheMarketer\ApiClient\Common\Data} prin DTO-uri concrete.
 */
final class DataTest extends PHPUnitTestCase
{
    public function testValidateAndCreateDropsUnknownKeys(): void
    {
        $dto = CampaignId::validateAndCreate(['id' => '42', 'extra' => 'x', 'other' => 'y']);

        $this->assertSame(['id' => '42'], $dto->toArray());
    }

    public function testOverriddenValidateAndCreateAlsoDropsUnknownKeys(): void
    {
        // CreateCampaignScheduling builds through Data::construct() in its own validateAndCreate().
        $dto = CreateCampaignScheduling::validateAndCreate([
            'send_at' => '2025-06-01 12:00',
            'use_optimal_time' => 0,
            'optimize_for' => 'opening',
            'typo' => 1,
        ]);

        $this->assertArrayNotHasKey('typo', $dto->toArray());
    }

    public function testNestedDtoDropsUnknownKeys(): void
    {
        $dto = SaveOrderProductLine::validateAndCreate(['product_id' => 1, 'price' => 1.0, 'quantity' => 1, 'colour' => 'red']);

        $this->assertArrayNotHasKey('colour', $dto->toArray());
    }

    public function testValidateAndCreateAcceptsKnownKeys(): void
    {
        $dto = CampaignId::validateAndCreate(['id' => '42']);

        $this->assertSame('42', $dto->id);
    }

    public function testToArrayIncludesScalarProperties(): void
    {
        $dto = CheckCredentials::validateAndCreate(['k' => 'a', 'r' => 'b', 'u' => 'c']);

        $this->assertSame(['k' => 'a', 'r' => 'b', 'u' => 'c'], $dto->toArray());
    }
}
