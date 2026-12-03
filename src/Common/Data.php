<?php

declare(strict_types=1);

namespace TheMarketer\ApiClient\Common;

use ReflectionMethod;
use ReflectionNamedType;
use ReflectionType;
use ReflectionUnionType;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use TheMarketer\ApiClient\Exception\ValidationException;

abstract class Data
{
    /**
     * Fields added after the first release (each nullable, defaulting to null). An invalid value in one of them —
     * a wrong type or a failed constraint — is dropped (treated as absent, not sent) instead of failing: older
     * client versions ignored these keys, so callers may already pass them with values the platform never saw.
     *
     * @var list<string>
     */
    protected const LENIENT_FIELDS = [];

    private static ?ValidatorInterface $validator = null;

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
     * ({@see \ArgumentCountError}), as before 0.2.0, except in {@see LENIENT_FIELDS}, where an invalid value is dropped.
     */
    protected static function construct(array $data): static
    {
        $params = [];
        foreach ((new ReflectionMethod(static::class, '__construct'))->getParameters() as $param) {
            $params[$param->getName()] = $param;
        }
        $data = array_intersect_key($data, $params);

        foreach (static::LENIENT_FIELDS as $field) {
            if (array_key_exists($field, $data) && !self::typeAccepts($params[$field]->getType(), $data[$field])) {
                unset($data[$field]);
            }
        }

        $instance = new static(...$data);
        $instance->dropInvalidLenientFields();

        return $instance;
    }

    private function dropInvalidLenientFields(): void
    {
        foreach (static::LENIENT_FIELDS as $field) {
            if ($this->{$field} !== null && count(self::validator()->validateProperty($this, $field)) > 0) {
                $this->{$field} = null;
            }
        }
    }

    /** Whether `$value` can be passed to a parameter of `$type` under strict_types. */
    private static function typeAccepts(?ReflectionType $type, mixed $value): bool
    {
        if ($type === null || ($value === null && $type->allowsNull())) {
            return true;
        }

        $types = $type instanceof ReflectionUnionType ? $type->getTypes() : [$type];
        foreach ($types as $named) {
            if (!$named instanceof ReflectionNamedType) {
                return true;
            }
            $name = $named->getName();
            $accepted = match ($name) {
                'mixed' => true,
                'int' => is_int($value),
                'float' => is_float($value) || is_int($value),
                'string' => is_string($value),
                'bool' => is_bool($value),
                'array' => is_array($value),
                'null' => $value === null,
                default => $value instanceof $name,
            };
            if ($accepted) {
                return true;
            }
        }

        return false;
    }

    private static function validator(): ValidatorInterface
    {
        return self::$validator ??= Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator();
    }

    protected function validate(): void
    {
        $violations = self::validator()->validate($this);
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