<?php

declare(strict_types=1);

namespace Domain\Billing\Domain;

use Domain\Billing\Domain\Enums\SubscriptionStatus;
use Domain\Billing\Domain\Events\SubscriptionCanceled;
use Domain\Billing\Domain\Events\SubscriptionCreated;
use Domain\Billing\Domain\Events\SubscriptionRenewed;
use Domain\Shared\Domain\AggregateRoot;
use Domain\Shared\Domain\DateTimeValue;
use Domain\Shared\Domain\Uuid;

class Subscription extends AggregateRoot
{
    private Uuid $organizationId;
    private Uuid $planId;
    private SubscriptionStatus $status;
    private DateTimeValue $currentPeriodStart;
    private DateTimeValue $currentPeriodEnd;
    private ?DateTimeValue $canceledAt;
    private ?string $paymentProvider;
    private ?string $paymentProviderSubscriptionId;
    private ?DateTimeValue $trialEndsAt;
    private DateTimeValue $createdAt;
    private DateTimeValue $updatedAt;

    public function __construct(
        Uuid $id,
        Uuid $organizationId,
        Uuid $planId,
        SubscriptionStatus $status,
        DateTimeValue $currentPeriodStart,
        DateTimeValue $currentPeriodEnd,
        ?string $paymentProvider = null,
        ?string $paymentProviderSubscriptionId = null,
        ?DateTimeValue $trialEndsAt = null
    ) {
        $this->id = $id;
        $this->organizationId = $organizationId;
        $this->planId = $planId;
        $this->status = $status;
        $this->currentPeriodStart = $currentPeriodStart;
        $this->currentPeriodEnd = $currentPeriodEnd;
        $this->paymentProvider = $paymentProvider;
        $this->paymentProviderSubscriptionId = $paymentProviderSubscriptionId;
        $this->trialEndsAt = $trialEndsAt;
        $this->canceledAt = null;
        $this->createdAt = DateTimeValue::now();
        $this->updatedAt = DateTimeValue::now();

        $this->recordEvent(new SubscriptionCreated($id, DateTimeValue::now(), $organizationId, $planId));
    }

    public static function create(
        Uuid $id,
        Uuid $organizationId,
        Uuid $planId,
        Plan $plan,
        ?int $trialDays = null,
        ?string $paymentProvider = null,
        ?string $paymentProviderSubscriptionId = null
    ): self {
        $now = DateTimeValue::now();
        $periodStart = $now;
        
        if ($plan->interval()->value() === 'monthly') {
            $periodEnd = $now->addDays(30);
        } else {
            $periodEnd = $now->addDays(365);
        }

        $trialEndsAt = $trialDays ? $now->addDays($trialDays) : null;
        $status = $trialEndsAt ? SubscriptionStatus::trialing() : SubscriptionStatus::active();

        return new self(
            $id,
            $organizationId,
            $planId,
            $status,
            $periodStart,
            $periodEnd,
            $paymentProvider,
            $paymentProviderSubscriptionId,
            $trialEndsAt
        );
    }

    public function organizationId(): Uuid
    {
        return $this->organizationId;
    }

    public function planId(): Uuid
    {
        return $this->planId;
    }

    public function status(): SubscriptionStatus
    {
        return $this->status;
    }

    public function currentPeriodStart(): DateTimeValue
    {
        return $this->currentPeriodStart;
    }

    public function currentPeriodEnd(): DateTimeValue
    {
        return $this->currentPeriodEnd;
    }

    public function canceledAt(): ?DateTimeValue
    {
        return $this->canceledAt;
    }

    public function paymentProvider(): ?string
    {
        return $this->paymentProvider;
    }

    public function paymentProviderSubscriptionId(): ?string
    {
        return $this->paymentProviderSubscriptionId;
    }

    public function trialEndsAt(): ?DateTimeValue
    {
        return $this->trialEndsAt;
    }

    public function createdAt(): DateTimeValue
    {
        return $this->createdAt;
    }

    public function updatedAt(): DateTimeValue
    {
        return $this->updatedAt;
    }

    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    public function isTrialing(): bool
    {
        return $this->status->equals(SubscriptionStatus::trialing());
    }

    public function isCanceled(): bool
    {
        return $this->canceledAt !== null;
    }

    public function trialHasExpired(): bool
    {
        if ($this->trialEndsAt === null) {
            return false;
        }
        return DateTimeValue::now()->isAfter($this->trialEndsAt);
    }

    public function endTrial(): void
    {
        if ($this->isTrialing() && $this->trialHasExpired()) {
            $this->status = SubscriptionStatus::active();
            $this->trialEndsAt = null;
            $this->updatedAt = DateTimeValue::now();
        }
    }

    public function renew(Plan $plan): void
    {
        $this->currentPeriodStart = $this->currentPeriodEnd;
        
        if ($plan->interval()->value() === 'monthly') {
            $this->currentPeriodEnd = $this->currentPeriodStart->addDays(30);
        } else {
            $this->currentPeriodEnd = $this->currentPeriodStart->addDays(365);
        }
        
        $this->status = SubscriptionStatus::active();
        $this->updatedAt = DateTimeValue::now();

        $this->recordEvent(new SubscriptionRenewed(
            $this->id,
            DateTimeValue::now(),
            $this->organizationId,
            $this->currentPeriodEnd
        ));
    }

    public function cancel(bool $immediately = false): void
    {
        $this->canceledAt = DateTimeValue::now();
        
        if ($immediately) {
            $this->status = SubscriptionStatus::canceled();
        }
        
        $this->updatedAt = DateTimeValue::now();

        $this->recordEvent(new SubscriptionCanceled(
            $this->id,
            DateTimeValue::now(),
            $this->organizationId,
            $immediately
        ));
    }

    public function markAsPastDue(): void
    {
        $this->status = SubscriptionStatus::pastDue();
        $this->updatedAt = DateTimeValue::now();
    }

    public function markAsUnpaid(): void
    {
        $this->status = SubscriptionStatus::unpaid();
        $this->updatedAt = DateTimeValue::now();
    }

    public function changePlan(Uuid $newPlanId): void
    {
        $this->planId = $newPlanId;
        $this->updatedAt = DateTimeValue::now();
    }
}
