<?php

declare(strict_types=1);

namespace Domain\Organization\Domain;

use Domain\Shared\Domain\Uuid;

interface OrganizationRepository
{
    public function findById(Uuid $id): ?Organization;
    public function findBySlug(string $slug): ?Organization;
    public function findByMemberId(Uuid $userId): array;
    public function save(Organization $organization): void;
    public function delete(Organization $organization): void;
}
