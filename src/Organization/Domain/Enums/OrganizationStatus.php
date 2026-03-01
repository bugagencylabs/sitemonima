<?php

declare(strict_types=1);

namespace Domain\Organization\Domain\Enums;

use Domain\Shared\Domain\Enum;

class OrganizationStatus extends Enum
{
    public const ACTIVE = 'active';
    public const SUSPENDED = 'suspended';
    public const PENDING = 'pending';

    public static function values(): array
    {
        return [self::ACTIVE, self::SUSPENDED, self::PENDING];
    }

    public static function active(): self
    {
        return new self(self::ACTIVE);
    }

    public static function suspended(): self
    {
        return new self(self::SUSPENDED);
    }

    public static function pending(): self
    {
        return new self(self::PENDING);
    }
}
