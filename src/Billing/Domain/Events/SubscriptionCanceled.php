<?php

declare(strict_types=1);

namespace Domain\Billing\Domain\Events;

use Domain\Shared\Domain\DateTimeValue;
use Domain\Shared\Domain\DomainEvent;
use Domain\Shared\Domain\Uuid;

class SubscriptionCanceled extends DomainEvent
{
    public function __construct(
        Uuid $aggregateId,
        DateTimeValue $occurredAt,
        private Uuid $organizationId,
        private bool $immediate
    ) {
        parent::__construct($aggregateId, $occurredAt);
    }

    public function organizationId(): Uuid
    {
        return $this->organizationId;
    }

    public function isImmediate(): bool
    {
        return $this->immediate;
    }

    public function eventName(): string
    {
        return 'billing.subscription_canceled';
    }
}
