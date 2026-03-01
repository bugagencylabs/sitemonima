<?php

declare(strict_types=1);

namespace Domain\Monitoring\Domain\Enums;

use Domain\Shared\Domain\Enum;

class IncidentStatus extends Enum
{
    public const OPEN = 'open';
    public const INVESTIGATING = 'investigating';
    public const IDENTIFIED = 'identified';
    public const MONITORING = 'monitoring';
    public const RESOLVED = 'resolved';

    public static function values(): array
    {
        return [self::OPEN, self::INVESTIGATING, self::IDENTIFIED, self::MONITORING, self::RESOLVED];
    }

    public static function open(): self
    {
        return new self(self::OPEN);
    }

    public static function investigating(): self
    {
        return new self(self::INVESTIGATING);
    }

    public static function identified(): self
    {
        return new self(self::IDENTIFIED);
    }

    public static function monitoring(): self
    {
        return new self(self::MONITORING);
    }

    public static function resolved(): self
    {
        return new self(self::RESOLVED);
    }

    public function isResolved(): bool
    {
        return $this->value === self::RESOLVED;
    }

    public function isOpen(): bool
    {
        return in_array($this->value, [self::OPEN, self::INVESTIGATING, self::IDENTIFIED, self::MONITORING], true);
    }
}
