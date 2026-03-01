<?php

namespace Domain\Billing\Application\DTOs;

class ProcessPaymentDTO
{
    public function __construct(
        public readonly string $subscriptionId,
        public readonly int $amountCents,
        public readonly string $currency = 'USD',
        public readonly ?string $paymentProvider = null,
        public readonly ?string $paymentProviderPaymentId = null
    ) {
    }
}
