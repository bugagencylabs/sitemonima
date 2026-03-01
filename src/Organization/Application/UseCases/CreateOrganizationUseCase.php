<?php

namespace Domain\Organization\Application\UseCases;

use Domain\Billing\Domain\PlanRepository;
use Domain\Billing\Domain\Subscription;
use Domain\Billing\Domain\SubscriptionRepository;
use Domain\Organization\Application\DTOs\CreateOrganizationDTO;
use Domain\Organization\Domain\Organization;
use Domain\Organization\Domain\OrganizationRepository;
use Domain\Shared\Domain\Uuid;
use Domain\User\Domain\UserRepository;

class CreateOrganizationUseCase
{
    public function __construct(
        private readonly OrganizationRepository $organizationRepository,
        private readonly UserRepository $userRepository,
        private readonly PlanRepository $planRepository,
        private readonly SubscriptionRepository $subscriptionRepository
    ) {
    }

    public function execute(CreateOrganizationDTO $dto): Organization
    {
        // Validate owner exists
        $owner = $this->userRepository->findById(Uuid::generate($dto->ownerId));
        if (!$owner) {
            throw new \InvalidArgumentException('Owner not found');
        }

        // Create organization
        $organization = Organization::create(
            Uuid::generate(),
            $dto->name,
            $dto->slug,
            Uuid::generate($dto->ownerId),
            $dto->billingEmail,
            $dto->logoUrl
        );

        $this->organizationRepository->save($organization);

        // Create free subscription
        $freePlan = $this->planRepository->findBySlug('free');
        if ($freePlan) {
            $subscription = Subscription::create(
                Uuid::generate(),
                $organization->id(),
                $freePlan->id(),
                $freePlan,
                null, // No trial for free plan
                null,
                null
            );
            $this->subscriptionRepository->save($subscription);
        }

        return $organization;
    }
}
