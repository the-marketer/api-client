<?php

declare(strict_types=1);

namespace TheMarketer\ApiClient\Common;

use ReflectionMethod;
use ReflectionParameter;
use Symfony\Component\Validator\Validation;
use TheMarketer\ApiClient\Exception\ValidationException;

abstract class Data
{
    /**
     * Builds the DTO from `$data` and validates it.
     *
     * A key that is not a constructor parameter is silently dropped (never sent on the wire), so callers that
     * pass extra fields — e.g. a whole row from their own storage — keep working as the DTO evolves.
     */
    public static function validateAndCreate(array $data): static
    {
        $instance = static::construct($data);
        $instance->validate();

        return $instance;
    }

    /**
     * `new static(...$data)` keeping only constructor parameters; no validation.
     * DTOs that override {@see validateAndCreate()} build through this so they share the same rules.
     * A value of the wrong type, or a missing required key, throws PHP's own {@see \TypeError}
     * ({@see \ArgumentCountError}), as before 0.2.0.
     */
    protected static function construct(array $data): static
    {
        $params = array_map(
            fn(ReflectionParameter $p) => $p->getName(),
            (new ReflectionMethod(static::class, '__construct'))->getParameters(),
        );
        $data = array_intersect_key($data, array_flip($params));

        return new static(...$data);
    }

    protected function validate(): void
    {
        $validator = Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator();

        $violations = $validator->validate($this);
        if (count($violations) > 0) {
            $messages = [];
            foreach ($violations as $violation) {
                $messages[] = $violation->getPropertyPath() . ': ' . $violation->getMessage();
            }

            throw new ValidationException(implode(', ', $messages));
        }
    }

    public function toArray(): array
    {
        $result = [];
        foreach (get_object_vars($this) as $key => $value) {
            if ($value instanceof self) {
                $result[$key] = $value->toArray();
            } elseif (is_array($value)) {
                $result[$key] = array_map(
                    fn($item) => $item instanceof self ? $item->toArray() : $item,
                    $value
                );
            } else {
                $result[$key] = $value;
            }
        }

        return $result;
    }
}