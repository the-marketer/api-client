<?php

declare(strict_types=1);

namespace TheMarketer\ApiClient\DTO\Orders;

use Symfony\Component\Validator\Constraints as Assert;
use TheMarketer\ApiClient\Common\AbstractPayload;
use TheMarketer\ApiClient\Common\PayloadArrayNormalizer;
use TheMarketer\ApiClient\Exception\ValidationException;

class SaveOrderProductLine extends AbstractPayload
{
    /** Added after the first release: an invalid value is dropped, see {@see \TheMarketer\ApiClient\Common\Data::LENIENT_FIELDS}. */
    protected const LENIENT_FIELDS = ['sale_price', 'variation'];

    /**
     * @param int|string $product_id the merchant's product id or the product SKU (the platform looks up both), sent as given
     * @param float|null $sale_price the price actually paid per unit; the platform prefers it to `price` when present
     * @param SaveOrderProductVariation|null $variation the variant bought, `{id, sku}`; pass it as an array
     */
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Regex(pattern: '/\S/', message: 'product_id must not be blank.')]
        #[Assert\NotEqualTo(value: '0', message: 'product_id must not be 0.')]
        public int|string $product_id,
        #[Assert\PositiveOrZero]
        #[Assert\Type('float')]
        public float $price,
        #[Assert\Positive]
        public int $quantity,
        #[Assert\Type('string')]
        public ?string $variation_sku = null,
        #[Assert\PositiveOrZero]
        #[Assert\Type('float')]
        public ?float $sale_price = null,
        #[Assert\Valid]
        public ?SaveOrderProductVariation $variation = null,
    ) {}

    public static function validateAndCreate(array $data): static
    {
        $data = PayloadArrayNormalizer::coerceNumericStrings($data, ['quantity'], ['price', 'sale_price']);
        if (isset($data['variation']) && !$data['variation'] instanceof SaveOrderProductVariation) {
            $data['variation'] = self::variationOrNull($data['variation']);
        }

        return parent::validateAndCreate($data);
    }

    /**
     * `variation_sku`, `sale_price` and `variation` are sent when there is one (the platform does not read
     * `variation_sku`; it stores `variation` as sent; many variants have no SKU).
     */
    public function toApiPayload(): array
    {
        $payload = self::filterNonEmpty($this->toArray());
        if ($this->variation !== null) {
            $payload['variation'] = $this->variation->toApiPayload();
        }

        return $payload;
    }

    /** An invalid variation is dropped, as older versions ignored the key. */
    private static function variationOrNull(mixed $variation): ?SaveOrderProductVariation
    {
        if (!is_array($variation)) {
            return null;
        }
        try {
            return SaveOrderProductVariation::validateAndCreate($variation);
        } catch (ValidationException|\TypeError) {
            return null;
        }
    }
}
