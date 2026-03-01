<?php

namespace Domain\Organization\Application\UseCases;

use Domain\Organization\Application\DTOs\InviteMemberDTO;
use Domain\Organization\Domain\Enums\OrganizationRole;
use Domain\Organization\Domain\OrganizationRepository;
use Domain\Shared\Domain\Uuid;
use Domain\User\Domain\UserRepository;

class InviteMemberUseCase
{
    public function __construct(
        private readonly OrganizationRepository $organizationRepository,
        private readonly UserRepository $userRepository
    ) {
    }

    public function execute(InviteMemberDTO $dto): void
    {
        $organization = $this->organizationRepository->findById(Uuid::generate($dto->organizationId));
        if (!$organization) {
            throw new \InvalidArgumentException('Organization not found');
        }

        $user = $this->userRepository->findById(Uuid::generate($dto->userId));
        if (!$user) {
            throw new \InvalidArgumentException('User not found');
        }

        if ($organization->hasMember(Uuid::generate($dto->userId))) {
            throw new \InvalidArgumentException('User is already a member of this organization');
        }

        $role = new OrganizationRole($dto->role);
        $organization->addMember(Uuid::generate($dto->userId), $role);
        
        $this->organizationRepository->save($organization);
    }
}
