<?php

declare(strict_types=1);

namespace Domain\Billing\Domain;

use Domain\Shared\Domain\Uuid;

interface PlanRepository
{
    public function findById(Uuid $id): ?Plan;
    public function findBySlug(string $slug): ?Plan;
    public function findActive(): array;
    public function save(Plan $plan): void;
}
