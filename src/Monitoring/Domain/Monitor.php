<?php

declare(strict_types=1);

namespace Domain\Monitoring\Domain;

use Domain\Monitoring\Domain\Enums\CheckResultStatus;
use Domain\Monitoring\Domain\Enums\IncidentStatus;
use Domain\Monitoring\Domain\Enums\MonitorStatus;
use Domain\Monitoring\Domain\Enums\MonitorType;
use Domain\Monitoring\Domain\Events\IncidentCreated;
use Domain\Monitoring\Domain\Events\IncidentResolved;
use Domain\Monitoring\Domain\Events\MonitorCreated;
use Domain\Monitoring\Domain\Events\MonitorPaused;
use Domain\Monitoring\Domain\Events\MonitorResumed;
use Domain\Monitoring\Domain\Events\MonitorStatusChanged;
use Domain\Shared\Domain\AggregateRoot;
use Domain\Shared\Domain\DateTimeValue;
use Domain\Shared\Domain\Uuid;

class Monitor extends AggregateRoot
{
    private Uuid $organizationId;
    private string $name;
    private MonitorType $type;
    private string $target;
    private ?string $method;
    private ?array $headers;
    private ?string $body;
    private int $intervalMinutes;
    private int $timeoutSeconds;
    private array $expectedStatusCodes;
    private int $consecutiveThreshold;
    private MonitorStatus $currentStatus;
    private int $consecutiveFailures = 0;
    private int $consecutiveSuccesses = 0;
    private ?DateTimeValue $lastCheckedAt;
    private ?DateTimeValue $nextCheckAt;
    private ?DateTimeValue $lastStatusChangeAt;
    private bool $enabled;
    private DateTimeValue $createdAt;
    private DateTimeValue $updatedAt;
    /** @var CheckResult[] */
    private array $checkResults = [];
    /** @var Incident[] */
    private array $incidents = [];

    public function __construct(
        Uuid $id,
        Uuid $organizationId,
        string $name,
        MonitorType $type,
        string $target,
        ?string $method = null,
        ?array $headers = null,
        ?string $body = null,
        int $intervalMinutes = 5,
        int $timeoutSeconds = 30,
        array $expectedStatusCodes = [200],
        int $consecutiveThreshold = 2
    ) {
        $this->id = $id;
        $this->organizationId = $organizationId;
        $this->name = $name;
        $this->type = $type;
        $this->target = $target;
        $this->method = $method ?? 'GET';
        $this->headers = $headers;
        $this->body = $body;
        $this->intervalMinutes = $intervalMinutes;
        $this->timeoutSeconds = $timeoutSeconds;
        $this->expectedStatusCodes = $expectedStatusCodes;
        $this->consecutiveThreshold = $consecutiveThreshold;
        $this->currentStatus = MonitorStatus::pending();
        $this->enabled = true;
        $this->createdAt = DateTimeValue::now();
        $this->updatedAt = DateTimeValue::now();
        $this->scheduleNextCheck();

        $this->recordEvent(new MonitorCreated($id, DateTimeValue::now(), $organizationId, $name, $type->value()));
    }

    public static function create(
        Uuid $id,
        Uuid $organizationId,
        string $name,
        MonitorType $type,
        string $target,
        ?string $method = null,
        ?array $headers = null,
        ?string $body = null,
        int $intervalMinutes = 5,
        int $timeoutSeconds = 30,
        array $expectedStatusCodes = [200],
        int $consecutiveThreshold = 2
    ): self {
        return new self($id, $organizationId, $name, $type, $target, $method, $headers, $body, 
                       $intervalMinutes, $timeoutSeconds, $expectedStatusCodes, $consecutiveThreshold);
    }

    public function organizationId(): Uuid
    {
        return $this->organizationId;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function type(): MonitorType
    {
        return $this->type;
    }

    public function target(): string
    {
        return $this->target;
    }

    public function currentStatus(): MonitorStatus
    {
        return $this->currentStatus;
    }

    public function intervalMinutes(): int
    {
        return $this->intervalMinutes;
    }

    public function timeoutSeconds(): int
    {
        return $this->timeoutSeconds;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function isUp(): bool
    {
        return $this->currentStatus->equals(MonitorStatus::up());
    }

    public function isDown(): bool
    {
        return $this->currentStatus->equals(MonitorStatus::down());
    }

    public function isPaused(): bool
    {
        return $this->currentStatus->equals(MonitorStatus::paused());
    }

    public function update(
        string $name,
        ?string $target = null,
        ?string $method = null,
        ?array $headers = null,
        ?string $body = null,
        ?int $intervalMinutes = null,
        ?int $timeoutSeconds = null,
        ?array $expectedStatusCodes = null,
        ?int $consecutiveThreshold = null
    ): void {
        $this->name = $name;
        if ($target !== null) $this->target = $target;
        if ($method !== null) $this->method = $method;
        if ($headers !== null) $this->headers = $headers;
        if ($body !== null) $this->body = $body;
        if ($intervalMinutes !== null) $this->intervalMinutes = $intervalMinutes;
        if ($timeoutSeconds !== null) $this->timeoutSeconds = $timeoutSeconds;
        if ($expectedStatusCodes !== null) $this->expectedStatusCodes = $expectedStatusCodes;
        if ($consecutiveThreshold !== null) $this->consecutiveThreshold = $consecutiveThreshold;
        
        $this->updatedAt = DateTimeValue::now();
        $this->scheduleNextCheck();
    }

    public function pause(): void
    {
        $this->enabled = false;
        $previousStatus = $this->currentStatus;
        $this->currentStatus = MonitorStatus::paused();
        $this->updatedAt = DateTimeValue::now();
        
        $this->recordEvent(new MonitorPaused($this->id, DateTimeValue::now(), $previousStatus->value()));
    }

    public function resume(): void
    {
        $this->enabled = true;
        $this->currentStatus = MonitorStatus::pending();
        $this->consecutiveFailures = 0;
        $this->consecutiveSuccesses = 0;
        $this->updatedAt = DateTimeValue::now();
        $this->scheduleNextCheck();
        
        $this->recordEvent(new MonitorResumed($this->id, DateTimeValue::now()));
    }

    public function recordCheck(
        CheckResultStatus $status,
        int $responseTimeMs,
        ?int $httpStatusCode = null,
        ?string $errorMessage = null
    ): CheckResult {
        $result = new CheckResult(
            Uuid::generate(),
            $this->id,
            $status,
            $responseTimeMs,
            $httpStatusCode,
            $errorMessage,
            DateTimeValue::now()
        );
        
        $this->checkResults[] = $result;
        $this->lastCheckedAt = DateTimeValue::now();
        $this->scheduleNextCheck();

        // Update consecutive counts
        if ($status->equals(CheckResultStatus::success())) {
            $this->consecutiveSuccesses++;
            $this->consecutiveFailures = 0;
        } else {
            $this->consecutiveFailures++;
            $this->consecutiveSuccesses = 0;
        }

        // Evaluate status change
        $this->evaluateStatus();
        
        return $result;
    }

    private function evaluateStatus(): void
    {
        $oldStatus = $this->currentStatus;

        // Only evaluate if we have enough consecutive results
        if ($this->consecutiveSuccesses >= $this->consecutiveThreshold) {
            if (!$this->currentStatus->equals(MonitorStatus::up())) {
                $this->currentStatus = MonitorStatus::up();
                $this->lastStatusChangeAt = DateTimeValue::now();
                $this->resolveOpenIncident();
            }
        } elseif ($this->consecutiveFailures >= $this->consecutiveThreshold) {
            if (!$this->currentStatus->equals(MonitorStatus::down())) {
                $this->currentStatus = MonitorStatus::down();
                $this->lastStatusChangeAt = DateTimeValue::now();
                $this->createIncident();
            }
        }

        if (!$oldStatus->equals($this->currentStatus)) {
            $this->recordEvent(new MonitorStatusChanged(
                $this->id,
                DateTimeValue::now(),
                $oldStatus->value(),
                $this->currentStatus->value()
            ));
        }
    }

    private function createIncident(): void
    {
        $incident = Incident::create(
            Uuid::generate(),
            $this->id,
            $this->organizationId,
            "Monitor {$this->name} is down",
            "The monitor {$this->name} ({$this->target}) has failed {$this->consecutiveFailures} consecutive checks.",
            IncidentStatus::open()
        );
        
        $this->incidents[] = $incident;
        
        $this->recordEvent(new IncidentCreated(
            $this->id,
            DateTimeValue::now(),
            $incident->id(),
            $this->organizationId
        ));
    }

    private function resolveOpenIncident(): void
    {
        foreach ($this->incidents as $incident) {
            if ($incident->isOpen()) {
                $incident->resolve();
                
                $this->recordEvent(new IncidentResolved(
                    $this->id,
                    DateTimeValue::now(),
                    $incident->id(),
                    $this->organizationId
                ));
                break;
            }
        }
    }

    public function scheduleNextCheck(): void
    {
        $this->nextCheckAt = DateTimeValue::now()->addMinutes($this->intervalMinutes);
    }

    public function isDueForCheck(): bool
    {
        if (!$this->enabled || $this->isPaused()) {
            return false;
        }
        return $this->nextCheckAt === null || DateTimeValue::now()->isAfter($this->nextCheckAt);
    }

    public function incidents(): array
    {
        return $this->incidents;
    }

    public function openIncident(): ?Incident
    {
        foreach ($this->incidents as $incident) {
            if ($incident->isOpen()) {
                return $incident;
            }
        }
        return null;
    }

    public function lastCheckedAt(): ?DateTimeValue
    {
        return $this->lastCheckedAt;
    }

    public function nextCheckAt(): ?DateTimeValue
    {
        return $this->nextCheckAt;
    }
}
