<?php

declare(strict_types=1);

namespace Domain\User\Domain;

use Domain\Shared\Domain\Uuid;

interface UserRepository
{
    public function findById(Uuid $id): ?User;
    public function findByEmail(string $email): ?User;
    public function save(User $user): void;
    public function delete(User $user): void;
}
