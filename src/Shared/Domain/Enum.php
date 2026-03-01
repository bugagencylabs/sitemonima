<?php

declare(strict_types=1);

namespace Domain\Shared\Domain;

abstract class Enum
{
    private string $value;

    public function __construct(string $value)
    {
        if (!in_array($value, static::values(), true)) {
            throw new \InvalidArgumentException("Invalid value: {$value}");
        }
        $this->value = $value;
    }

    abstract public static function values(): array;

    public function value(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
