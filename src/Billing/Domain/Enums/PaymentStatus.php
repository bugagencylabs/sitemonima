<?php

declare(strict_types=1);

namespace Domain\Billing\Domain\Enums;

use Domain\Shared\Domain\Enum;

class PaymentStatus extends Enum
{
    public const PENDING = 'pending';
    public const COMPLETED = 'completed';
    public const FAILED = 'failed';
    public const REFUNDED = 'refunded';

    public static function values(): array
    {
        return [self::PENDING, self::COMPLETED, self::FAILED, self::REFUNDED];
    }

    public static function pending(): self
    {
        return new self(self::PENDING);
    }

    public static function completed(): self
    {
        return new self(self::COMPLETED);
    }

    public static function failed(): self
    {
        return new self(self::FAILED);
    }

    public static function refunded(): self
    {
        return new self(self::REFUNDED);
    }
}
