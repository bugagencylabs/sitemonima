<?php

declare(strict_types=1);

namespace Domain\Billing\Domain\Enums;

use Domain\Shared\Domain\Enum;

class PlanInterval extends Enum
{
    public const MONTHLY = 'monthly';
    public const YEARLY = 'yearly';

    public static function values(): array
    {
        return [self::MONTHLY, self::YEARLY];
    }

    public static function monthly(): self
    {
        return new self(self::MONTHLY);
    }

    public static function yearly(): self
    {
        return new self(self::YEARLY);
    }
}
