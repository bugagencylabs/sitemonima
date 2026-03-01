<?php

namespace Domain\Monitoring\Application\DTOs;

class UpdateMonitorDTO
{
    public function __construct(
        public readonly string $id,
        public readonly ?string $name = null,
        public readonly ?string $target = null,
        public readonly ?string $method = null,
        public readonly ?array $headers = null,
        public readonly ?string $body = null,
        public readonly ?int $intervalMinutes = null,
        public readonly ?int $timeoutSeconds = null,
        public readonly ?array $expectedStatusCodes = null,
        public readonly ?int $consecutiveThreshold = null
    ) {
    }
}
