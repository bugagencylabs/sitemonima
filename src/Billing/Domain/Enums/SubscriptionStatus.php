<?php

declare(strict_types=1);

namespace Domain\Billing\Domain\Enums;

use Domain\Shared\Domain\Enum;

class SubscriptionStatus extends Enum
{
    public const TRIALING = 'trialing';
    public const ACTIVE = 'active';
    public const PAST_DUE = 'past_due';
    public const CANCELED = 'canceled';
    public const UNPAID = 'unpaid';

    public static function values(): array
    {
        return [self::TRIALING, self::ACTIVE, self::PAST_DUE, self::CANCELED, self::UNPAID];
    }

    public static function trialing(): self
    {
        return new self(self::TRIALING);
    }

    public static function active(): self
    {
        return new self(self::ACTIVE);
    }

    public static function pastDue(): self
    {
        return new self(self::PAST_DUE);
    }

    public static function canceled(): self
    {
        return new self(self::CANCELED);
    }

    public static function unpaid(): self
    {
        return new self(self::UNPAID);
    }

    public function isActive(): bool
    {
        return in_array($this->value, [self::TRIALING, self::ACTIVE], true);
    }
}
