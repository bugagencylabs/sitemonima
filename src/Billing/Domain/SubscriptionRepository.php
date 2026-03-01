<?php

declare(strict_types=1);

namespace Domain\Billing\Domain;

use Domain\Shared\Domain\Uuid;

interface SubscriptionRepository
{
    public function findById(Uuid $id): ?Subscription;
    public function findByOrganizationId(Uuid $organizationId): ?Subscription;
    public function findActive(): array;
    public function findDueForRenewal(): array;
    public function save(Subscription $subscription): void;
}
