<?php

declare(strict_types=1);

namespace Domain\Monitoring\Domain\Enums;

use Domain\Shared\Domain\Enum;

class CheckResultStatus extends Enum
{
    public const SUCCESS = 'success';
    public const FAILURE = 'failure';

    public static function values(): array
    {
        return [self::SUCCESS, self::FAILURE];
    }

    public static function success(): self
    {
        return new self(self::SUCCESS);
    }

    public static function failure(): self
    {
        return new self(self::FAILURE);
    }
}
