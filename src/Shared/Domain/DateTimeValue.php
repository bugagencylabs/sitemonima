<?php

declare(strict_types=1);

namespace Domain\Shared\Domain;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

final class DateTimeValue extends ValueObject
{
    private DateTimeImmutable $value;

    public function __construct(DateTimeInterface $value)
    {
        $this->value = DateTimeImmutable::createFromInterface($value);
    }

    public static function now(?DateTimeZone $timezone = null): self
    {
        return new self(new DateTimeImmutable('now', $timezone));
    }

    public static function fromString(string $datetime, ?DateTimeZone $timezone = null): self
    {
        return new self(new DateTimeImmutable($datetime, $timezone));
    }

    public function value(): DateTimeImmutable
    {
        return $this->value;
    }

    public function equals(ValueObject $other): bool
    {
        if (!$other instanceof self) {
            return false;
        }
        return $this->value->format('Y-m-d H:i:s.u') === $other->value->format('Y-m-d H:i:s.u');
    }

    public function toString(): string
    {
        return $this->value->format(DateTimeInterface::ATOM);
    }

    public function isBefore(self $other): bool
    {
        return $this->value < $other->value;
    }

    public function isAfter(self $other): bool
    {
        return $this->value > $other->value;
    }

    public function diffInSeconds(self $other): int
    {
        return $this->value->getTimestamp() - $other->value->getTimestamp();
    }

    public function addMinutes(int $minutes): self
    {
        return new self($this->value->modify("+{$minutes} minutes"));
    }

    public function addDays(int $days): self
    {
        return new self($this->value->modify("+{$days} days"));
    }
}
