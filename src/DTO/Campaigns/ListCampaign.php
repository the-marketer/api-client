<?php

declare(strict_types=1);

namespace TheMarketer\ApiClient\DTO\Campaigns;

use Symfony\Component\Validator\Constraints as Assert;
use TheMarketer\ApiClient\Common\AbstractPayload;

/**
 * Body of `POST /campaigns/list`. The platform reads `search`, `type` and `start_date` only inside `filters`;
 * the top-level keys are still accepted and moved into `filters` (a value already in `filters` wins).
 *
 * The constructor keeps the types older versions took (strings): conversion happens when the payload is built,
 * and a value that cannot be converted never fails. A `filters` that is not an object (or a JSON object string)
 * is left out, as the platform ignored it before; a non-integer `page`/`limit` is sent as given.
 */
class ListCampaign extends AbstractPayload
{
    private const FILTER_KEYS = ['search', 'type', 'start_date'];

    /**
     * @param array<string, mixed>|string|null $filters an object, or a JSON object string
     * @param int|string|null                  $page    1 or more; an integer string is sent as an int
     * @param int|string|null                  $limit   1 or more (the platform caps it at 100); an integer string is sent as an int
     */
    public function __construct(
        public array|string|null $filters = null,
        #[Assert\Type('string')]
        public ?string $search = null,
        #[Assert\Type('string')]
        public ?string $type = null,
        #[Assert\Type('string')]
        public ?string $start_date = null,
        public int|string|null $page = null,
        public int|string|null $limit = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toApiPayload(): array
    {
        $filters = self::filtersArray($this->filters) ?? [];
        foreach (self::FILTER_KEYS as $key) {
            if (!array_key_exists($key, $filters) && $this->{$key} !== null && $this->{$key} !== '') {
                $filters[$key] = $this->{$key};
            }
        }

        return self::filterNonEmpty([
            'page' => self::intIfInteger($this->page),
            'limit' => self::intIfInteger($this->limit),
        ]) + ($filters !== [] ? ['filters' => $filters] : []);
    }

    /**
     * @param array<string, mixed>|string|null $filters
     *
     * @return array<string, mixed>|null null when there is no usable object
     */
    private static function filtersArray(array|string|null $filters): ?array
    {
        if (is_string($filters)) {
            try {
                $filters = json_decode($filters, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                return null;
            }
        }
        if (!is_array($filters) || ($filters !== [] && array_is_list($filters))) {
            return null;
        }

        return $filters;
    }

    private static function intIfInteger(int|string|null $value): int|string|null
    {
        if (is_string($value) && preg_match('/^\s*-?\d+\s*$/', $value)) {
            return (int) $value;
        }

        return $value;
    }
}
