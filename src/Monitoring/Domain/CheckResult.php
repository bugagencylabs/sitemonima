<?php

declare(strict_types=1);

namespace Domain\Monitoring\Domain;

use Domain\Monitoring\Domain\Enums\CheckResultStatus;
use Domain\Shared\Domain\DateTimeValue;
use Domain\Shared\Domain\Uuid;

class CheckResult
{
    private Uuid $id;
    private Uuid $monitorId;
    private CheckResultStatus $status;
    private int $responseTimeMs;
    private ?int $httpStatusCode;
    private ?string $errorMessage;
    private DateTimeValue $checkedAt;

    public function __construct(
        Uuid $id,
        Uuid $monitorId,
        CheckResultStatus $status,
        int $responseTimeMs,
        ?int $httpStatusCode = null,
        ?string $errorMessage = null,
        DateTimeValue $checkedAt
    ) {
        $this->id = $id;
        $this->monitorId = $monitorId;
        $this->status = $status;
        $this->responseTimeMs = $responseTimeMs;
        $this->httpStatusCode = $httpStatusCode;
        $this->errorMessage = $errorMessage;
        $this->checkedAt = $checkedAt;
    }

    public function id(): Uuid
    {
        return $this->id;
    }

    public function monitorId(): Uuid
    {
        return $this->monitorId;
    }

    public function status(): CheckResultStatus
    {
        return $this->status;
    }

    public function responseTimeMs(): int
    {
        return $this->responseTimeMs;
    }

    public function httpStatusCode(): ?int
    {
        return $this->httpStatusCode;
    }

    public function errorMessage(): ?string
    {
        return $this->errorMessage;
    }

    public function checkedAt(): DateTimeValue
    {
        return $this->checkedAt;
    }

    public function isSuccess(): bool
    {
        return $this->status->equals(CheckResultStatus::success());
    }

    public function isFailure(): bool
    {
        return $this->status->equals(CheckResultStatus::failure());
    }
}
