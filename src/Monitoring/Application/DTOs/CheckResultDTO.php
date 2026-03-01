<?php

namespace Domain\Monitoring\Application\DTOs;

class CheckResultDTO
{
    public function __construct(
        public readonly string $monitorId,
        public readonly string $status, // success, failure
        public readonly int $responseTimeMs,
        public readonly ?int $httpStatusCode = null,
        public readonly ?string $errorMessage = null
    ) {
    }
}
