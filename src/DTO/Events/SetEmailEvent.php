<?php

declare(strict_types=1);

namespace TheMarketer\ApiClient\DTO\Events;

use Symfony\Component\Validator\Constraints as Assert;
use TheMarketer\ApiClient\Common\AbstractPayload;

class SetEmailEvent extends AbstractPayload
{
    /** Added after the first release: an invalid value is dropped, see {@see \TheMarketer\ApiClient\Common\Data::LENIENT_FIELDS}. */
    protected const LENIENT_FIELDS = ['referrer'];

    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Type('string')]
        public string $did,
        #[Assert\NotBlank]
        #[Assert\Type('string')]
        public string $event,
        #[Assert\NotBlank]
        #[Assert\Email]
        public string $email_address,
        #[Assert\Type('string')]
        public ?string $firstname,
        #[Assert\Type('string')]
        public ?string $lastname,
        #[Assert\Type('string')]
        public ?string $phone,
        #[Assert\NotBlank]
        #[Assert\Url]
        public string $url,
        #[Assert\NotBlank]
        #[Assert\Type('string')]
        public string $http_user_agent,
        #[Assert\NotBlank]
        #[Assert\Type('string')]
        public string $remote_addr,
        #[Assert\Type('string')]
        public ?string $source = null,
        #[Assert\Type('string')]
        public ?string $referrer = null,
    ) {
    }

    /** `firstname`, `lastname` and `phone` keep their original positions but are optional: missing ones are null. */
    public static function validateAndCreate(array $data): static
    {
        return parent::validateAndCreate($data + ['firstname' => null, 'lastname' => null, 'phone' => null]);
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiPayload(): array
    {
        return array_merge(
            [
                'did' => $this->did,
                'event' => $this->event,
                'email_address' => $this->email_address,
                'url' => $this->url,
                'http_user_agent' => $this->http_user_agent,
                'remote_addr' => $this->remote_addr,
            ],
            self::filterNonEmpty([
                'firstname' => $this->firstname,
                'lastname' => $this->lastname,
                'phone' => $this->phone,
                'source' => $this->source,
                'referrer' => $this->referrer,
            ]),
        );
    }
}
