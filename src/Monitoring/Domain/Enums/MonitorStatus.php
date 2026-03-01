<?php

declare(strict_types=1);

namespace Domain\Monitoring\Domain\Enums;

use Domain\Shared\Domain\Enum;

class MonitorStatus extends Enum
{
    public const UP = 'up';
    public const DOWN = 'down';
    public const PENDING = 'pending';
    public const PAUSED = 'paused';

    public static function values(): array
    {
        return [self::UP, self::DOWN, self::PENDING, self::PAUSED];
    }

    public static function up(): self
    {
        return new self(self::UP);
    }

    public static function down(): self
    {
        return new self(self::DOWN);
    }

    public static function pending(): self
    {
        return new self(self::PENDING);
    }

    public static function paused(): self
    {
        return new self(self::PAUSED);
    }
}
