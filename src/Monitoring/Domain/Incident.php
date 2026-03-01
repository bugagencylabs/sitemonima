<?php

declare(strict_types=1);

namespace Domain\Monitoring\Domain;

use Domain\Monitoring\Domain\Enums\IncidentStatus;
use Domain\Shared\Domain\DateTimeValue;
use Domain\Shared\Domain\Uuid;

class Incident
{
    private Uuid $id;
    private Uuid $monitorId;
    private Uuid $organizationId;
    private string $title;
    private string $description;
    private IncidentStatus $status;
    private DateTimeValue $startedAt;
    private ?DateTimeValue $resolvedAt;
    /** @var IncidentUpdate[] */
    private array $updates = [];

    public function __construct(
        Uuid $id,
        Uuid $monitorId,
        Uuid $organizationId,
        string $title,
        string $description,
        IncidentStatus $status,
        DateTimeValue $startedAt
    ) {
        $this->id = $id;
        $this->monitorId = $monitorId;
        $this->organizationId = $organizationId;
        $this->title = $title;
        $this->description = $description;
        $this->status = $status;
        $this->startedAt = $startedAt;
        $this->resolvedAt = null;
    }

    public static function create(
        Uuid $id,
        Uuid $monitorId,
        Uuid $organizationId,
        string $title,
        string $description,
        IncidentStatus $status
    ): self {
        return new self($id, $monitorId, $organizationId, $title, $description, $status, DateTimeValue::now());
    }

    public function id(): Uuid
    {
        return $this->id;
    }

    public function monitorId(): Uuid
    {
        return $this->monitorId;
    }

    public function organizationId(): Uuid
    {
        return $this->organizationId;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function description(): string
    {
        return $this->description;
    }

    public function status(): IncidentStatus
    {
        return $this->status;
    }

    public function startedAt(): DateTimeValue
    {
        return $this->startedAt;
    }

    public function resolvedAt(): ?DateTimeValue
    {
        return $this->resolvedAt;
    }

    public function updates(): array
    {
        return $this->updates;
    }

    public function addUpdate(string $message, IncidentStatus $status): IncidentUpdate
    {
        $update = new IncidentUpdate(
            Uuid::generate(),
            $this->id,
            $message,
            $status,
            DateTimeValue::now()
        );
        
        $this->updates[] = $update;
        $this->status = $status;
        
        return $update;
    }

    public function resolve(): void
    {
        $this->status = IncidentStatus::resolved();
        $this->resolvedAt = DateTimeValue::now();
    }

    public function isOpen(): bool
    {
        return $this->status->isOpen();
    }

    public function isResolved(): bool
    {
        return $this->status->isResolved();
    }

    public function durationInSeconds(): ?int
    {
        if ($this->resolvedAt === null) {
            return DateTimeValue::now()->diffInSeconds($this->startedAt);
        }
        return $this->resolvedAt->diffInSeconds($this->startedAt);
    }
}
