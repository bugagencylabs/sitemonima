<?php

declare(strict_types=1);

namespace Domain\Billing\Domain;

use Domain\Shared\Domain\Uuid;

interface PaymentRepository
{
    public function findById(Uuid $id): ?Payment;
    public function findByOrganizationId(Uuid $organizationId): array;
    public function findBySubscriptionId(Uuid $subscriptionId): array;
    public function save(Payment $payment): void;
}
