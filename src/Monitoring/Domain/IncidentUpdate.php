<?php

declare(strict_types=1);

namespace Domain\Monitoring\Domain;

use Domain\Monitoring\Domain\Enums\IncidentStatus;
use Domain\Shared\Domain\DateTimeValue;
use Domain\Shared\Domain\Uuid;

class IncidentUpdate
{
    private Uuid $id;
    private Uuid $incidentId;
    private string $message;
    private IncidentStatus $status;
    private DateTimeValue $createdAt;

    public function __construct(
        Uuid $id,
        Uuid $incidentId,
        string $message,
        IncidentStatus $status,
        DateTimeValue $createdAt
    ) {
        $this->id = $id;
        $this->incidentId = $incidentId;
        $this->message = $message;
        $this->status = $status;
        $this->createdAt = $createdAt;
    }

    public function id(): Uuid
    {
        return $this->id;
    }

    public function incidentId(): Uuid
    {
        return $this->incidentId;
    }

    public function message(): string
    {
        return $this->message;
    }

    public function status(): IncidentStatus
    {
        return $this->status;
    }

    public function createdAt(): DateTimeValue
    {
        return $this->createdAt;
    }
}
