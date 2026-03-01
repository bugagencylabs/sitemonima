<?php

namespace Domain\Monitoring\Application\DTOs;

class CreateMonitorDTO
{
    public function __construct(
        public readonly string $organizationId,
        public readonly string $name,
        public readonly string $type,
        public readonly string $target,
        public readonly ?string $method = null,
        public readonly ?array $headers = null,
        public readonly ?string $body = null,
        public readonly int $intervalMinutes = 5,
        public readonly int $timeoutSeconds = 30,
        public readonly array $expectedStatusCodes = [200],
        public readonly int $consecutiveThreshold = 2
    ) {
    }
}
