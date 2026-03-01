<?php

declare(strict_types=1);

namespace Domain\Organization\Domain\Enums;

use Domain\Shared\Domain\Enum;

class OrganizationRole extends Enum
{
    public const OWNER = 'owner';
    public const ADMIN = 'admin';
    public const MEMBER = 'member';
    public const VIEWER = 'viewer';

    public static function values(): array
    {
        return [self::OWNER, self::ADMIN, self::MEMBER, self::VIEWER];
    }

    public static function owner(): self
    {
        return new self(self::OWNER);
    }

    public static function admin(): self
    {
        return new self(self::ADMIN);
    }

    public static function member(): self
    {
        return new self(self::MEMBER);
    }

    public static function viewer(): self
    {
        return new self(self::VIEWER);
    }
}
