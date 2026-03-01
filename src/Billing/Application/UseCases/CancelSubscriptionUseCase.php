<?php

namespace Domain\Billing\Application\UseCases;

use Domain\Billing\Domain\SubscriptionRepository;
use Domain\Shared\Domain\Uuid;

class CancelSubscriptionUseCase
{
    public function __construct(
        private readonly SubscriptionRepository $subscriptionRepository
    ) {
    }

    public function execute(string $subscriptionId, bool $immediately = false): void
    {
        $subscription = $this->subscriptionRepository->findById(Uuid::generate($subscriptionId));
        if (!$subscription) {
            throw new \InvalidArgumentException('Subscription not found');
        }

        $subscription->cancel($immediately);
        $this->subscriptionRepository->save($subscription);
    }
}
