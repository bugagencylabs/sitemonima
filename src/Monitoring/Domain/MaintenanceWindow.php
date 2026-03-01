<?php

declare(strict_types=1);

namespace Domain\Monitoring\Domain;

use Domain\Monitoring\Domain\Events\MaintenanceWindowCreated;
use Domain\Monitoring\Domain\Events\MaintenanceWindowStarted;
use Domain\Monitoring\Domain\Events\MaintenanceWindowEnded;
use Domain\Monitoring\Domain\Events\MaintenanceWindowCancelled;
use Domain\Shared\Domain\AggregateRoot;
use Domain\Shared\Domain\DateTimeValue;
use Domain\Shared\Domain\Uuid;

class MaintenanceWindow extends AggregateRoot
{
    private Uuid $organizationId;
    private string $title;
    private ?string $description;
    private DateTimeValue $startsAt;
    private DateTimeValue $endsAt;
    /** @var array<Uuid> */
    private array $monitorIds;
    private string $status; // scheduled, active, completed, cancelled
    private ?Uuid $createdBy;
    private DateTimeValue $createdAt;
    private DateTimeValue $updatedAt;
    private ?DateTimeValue $actualStartedAt = null;
    private ?DateTimeValue $actualEndedAt = null;
    private bool $suppressNotifications;
    private ?string $timezone;

    public function __construct(
        Uuid $id,
        Uuid $organizationId,
        string $title,
        ?string $description,
        DateTimeValue $startsAt,
        DateTimeValue $endsAt,
        array $monitorIds = [],
        ?Uuid $createdBy = null,
        bool $suppressNotifications = true,
        ?string $timezone = null
    ) {
        $this->id = $id;
        $this->organizationId = $organizationId;
        $this->title = $title;
        $this->description = $description;
        $this->startsAt = $startsAt;
        $this->endsAt = $endsAt;
        $this->monitorIds = $monitorIds;
        $this->createdBy = $createdBy;
        $this->status = 'scheduled';
        $this->suppressNotifications = $suppressNotifications;
        $this->timezone = $timezone ?? config('app.timezone', 'UTC');
        $this->createdAt = DateTimeValue::now();
        $this->updatedAt = DateTimeValue::now();

        $this->recordEvent(new MaintenanceWindowCreated(
            $id,
            DateTimeValue::now(),
            $organizationId,
            $title,
            $startsAt,
            $endsAt,
            $monitorIds
        ));
    }

    public static function create(
        Uuid $id,
        Uuid $organizationId,
        string $title,
        ?string $description,
        DateTimeValue $startsAt,
        DateTimeValue $endsAt,
        array $monitorIds = [],
        ?Uuid $createdBy = null,
        bool $suppressNotifications = true,
        ?string $timezone = null
    ): self {
        return new self($id, $organizationId, $title, $description, $startsAt, $endsAt, $monitorIds, $createdBy, $suppressNotifications, $timezone);
    }

    public function start(): void
    {
        if ($this->status !== 'scheduled') {
            throw new \DomainException("Cannot start maintenance window with status: {$this->status}");
        }

        $this->status = 'active';
        $this->actualStartedAt = DateTimeValue::now();
        $this->updatedAt = DateTimeValue::now();

        $this->recordEvent(new MaintenanceWindowStarted(
            $this->id,
            DateTimeValue::now(),
            $this->organizationId,
            $this->monitorIds
        ));
    }

    public function complete(): void
    {
        if ($this->status !== 'active') {
            throw new \DomainException("Cannot complete maintenance window with status: {$this->status}");
        }

        $this->status = 'completed';
        $this->actualEndedAt = DateTimeValue::now();
        $this->updatedAt = DateTimeValue::now();

        $this->recordEvent(new MaintenanceWindowEnded(
            $this->id,
            DateTimeValue::now(),
            $this->organizationId,
            $this->monitorIds,
            $this->calculateDuration()
        ));
    }

    public function cancel(?string $reason = null): void
    {
        if (in_array($this->status, ['completed', 'cancelled'])) {
            throw new \DomainException("Cannot cancel maintenance window with status: {$this->status}");
        }

        $wasActive = $this->status === 'active';
        $this->status = 'cancelled';
        $this->actualEndedAt = DateTimeValue::now();
        $this->updatedAt = DateTimeValue::now();

        $this->recordEvent(new MaintenanceWindowCancelled(
            $this->id,
            DateTimeValue::now(),
            $this->organizationId,
            $this->monitorIds,
            $wasActive,
            $reason
        ));
    }

    public function update(
        ?string $title = null,
        ?string $description = null,
        ?DateTimeValue $startsAt = null,
        ?DateTimeValue $endsAt = null,
        ?array $monitorIds = null,
        ?bool $suppressNotifications = null
    ): void {
        if ($this->status !== 'scheduled') {
            throw new \DomainException("Can only update scheduled maintenance windows");
        }

        if ($title !== null) $this->title = $title;
        if ($description !== null) $this->description = $description;
        if ($startsAt !== null) $this->startsAt = $startsAt;
        if ($endsAt !== null) $this->endsAt = $endsAt;
        if ($monitorIds !== null) $this->monitorIds = $monitorIds;
        if ($suppressNotifications !== null) $this->suppressNotifications = $suppressNotifications;
        
        $this->updatedAt = DateTimeValue::now();
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isScheduled(): bool
    {
        return $this->status === 'scheduled';
    }

    public function shouldAffectMonitor(Uuid $monitorId): bool
    {
        // If no specific monitors are set, affects all monitors in the organization
        if (empty($this->monitorIds)) {
            return true;
        }

        foreach ($this->monitorIds as $id) {
            if ($id->equals($monitorId)) {
                return true;
            }
        }
        return false;
    }

    public function isWithinWindow(): bool
    {
        $now = DateTimeValue::now();
        return $now->isAfter($this->startsAt) && $now->isBefore($this->endsAt);
    }

    public function isOverlapping(DateTimeValue $start, DateTimeValue $end): bool
    {
        return $this->startsAt->isBefore($end) && $this->endsAt->isAfter($start);
    }

    private function calculateDuration(): ?int
    {
        if (!$this->actualStartedAt) {
            return null;
        }
        
        $end = $this->actualEndedAt ?? DateTimeValue::now();
        return $this->actualStartedAt->diffInMinutes($end);
    }

    // Getters
    public function organizationId(): Uuid { return $this->organizationId; }
    public function title(): string { return $this->title; }
    public function description(): ?string { return $this->description; }
    public function startsAt(): DateTimeValue { return $this->startsAt; }
    public function endsAt(): DateTimeValue { return $this->endsAt; }
    public function status(): string { return $this->status; }
    public function monitorIds(): array { return $this->monitorIds; }
    public function suppressNotifications(): bool { return $this->suppressNotifications; }
    public function timezone(): string { return $this->timezone; }
    public function actualStartedAt(): ?DateTimeValue { return $this->actualStartedAt; }
    public function actualEndedAt(): ?DateTimeValue { return $this->actualEndedAt; }
}
