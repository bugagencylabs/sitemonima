<?php

namespace Domain\Billing\Application\UseCases;

use Domain\Billing\Application\DTOs\SubscribeDTO;
use Domain\Billing\Domain\PlanRepository;
use Domain\Billing\Domain\Subscription;
use Domain\Billing\Domain\SubscriptionRepository;
use Domain\Organization\Domain\OrganizationRepository;
use Domain\Shared\Domain\Uuid;

class SubscribeUseCase
{
    public function __construct(
        private readonly SubscriptionRepository $subscriptionRepository,
        private readonly PlanRepository $planRepository,
        private readonly OrganizationRepository $organizationRepository
    ) {
    }

    public function execute(SubscribeDTO $dto): Subscription
    {
        $organization = $this->organizationRepository->findById(Uuid::generate($dto->organizationId));
        if (!$organization) {
            throw new \InvalidArgumentException('Organization not found');
        }

        $plan = $this->planRepository->findById(Uuid::generate($dto->planId));
        if (!$plan || !$plan->isActive()) {
            throw new \InvalidArgumentException('Plan not found or inactive');
        }

        // Cancel existing subscription if any
        $existingSubscription = $this->subscriptionRepository->findByOrganizationId($organization->id());
        if ($existingSubscription) {
            $existingSubscription->cancel(true);
            $this->subscriptionRepository->save($existingSubscription);
        }

        $subscription = Subscription::create(
            Uuid::generate(),
            Uuid::generate($dto->organizationId),
            Uuid::generate($dto->planId),
            $plan,
            $dto->trialDays,
            $dto->paymentProvider,
            $dto->paymentProviderSubscriptionId
        );

        $this->subscriptionRepository->save($subscription);

        return $subscription;
    }
}
