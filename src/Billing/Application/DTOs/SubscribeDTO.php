<?php

namespace Domain\Billing\Application\DTOs;

class SubscribeDTO
{
    public function __construct(
        public readonly string $organizationId,
        public readonly string $planId,
        public readonly ?string $paymentProvider = null,
        public readonly ?string $paymentProviderSubscriptionId = null,
        public readonly ?int $trialDays = null
    ) {
    }
}
