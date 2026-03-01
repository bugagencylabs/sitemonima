<?php

declare(strict_types=1);

namespace Domain\Billing\Domain;

use Domain\Billing\Domain\Enums\PaymentStatus;
use Domain\Shared\Domain\DateTimeValue;
use Domain\Shared\Domain\Uuid;

class Payment
{
    private Uuid $id;
    private Uuid $organizationId;
    private Uuid $subscriptionId;
    private int $amountCents;
    private string $currency;
    private PaymentStatus $status;
    private ?string $paymentProvider;
    private ?string $paymentProviderPaymentId;
    private ?string $invoiceUrl;
    private ?string $receiptUrl;
    private ?string $failureReason;
    private DateTimeValue $createdAt;

    public function __construct(
        Uuid $id,
        Uuid $organizationId,
        Uuid $subscriptionId,
        int $amountCents,
        string $currency,
        PaymentStatus $status,
        ?string $paymentProvider = null,
        ?string $paymentProviderPaymentId = null,
        ?string $invoiceUrl = null,
        ?string $receiptUrl = null,
        ?string $failureReason = null
    ) {
        $this->id = $id;
        $this->organizationId = $organizationId;
        $this->subscriptionId = $subscriptionId;
        $this->amountCents = $amountCents;
        $this->currency = $currency;
        $this->status = $status;
        $this->paymentProvider = $paymentProvider;
        $this->paymentProviderPaymentId = $paymentProviderPaymentId;
        $this->invoiceUrl = $invoiceUrl;
        $this->receiptUrl = $receiptUrl;
        $this->failureReason = $failureReason;
        $this->createdAt = DateTimeValue::now();
    }

    public static function create(
        Uuid $id,
        Uuid $organizationId,
        Uuid $subscriptionId,
        int $amountCents,
        string $currency = 'USD',
        ?string $paymentProvider = null,
        ?string $paymentProviderPaymentId = null
    ): self {
        return new self(
            $id,
            $organizationId,
            $subscriptionId,
            $amountCents,
            $currency,
            PaymentStatus::pending(),
            $paymentProvider,
            $paymentProviderPaymentId
        );
    }

    public function id(): Uuid
    {
        return $this->id;
    }

    public function organizationId(): Uuid
    {
        return $this->organizationId;
    }

    public function subscriptionId(): Uuid
    {
        return $this->subscriptionId;
    }

    public function amountCents(): int
    {
        return $this->amountCents;
    }

    public function amountDollars(): float
    {
        return $this->amountCents / 100;
    }

    public function currency(): string
    {
        return $this->currency;
    }

    public function status(): PaymentStatus
    {
        return $this->status;
    }

    public function paymentProvider(): ?string
    {
        return $this->paymentProvider;
    }

    public function paymentProviderPaymentId(): ?string
    {
        return $this->paymentProviderPaymentId;
    }

    public function invoiceUrl(): ?string
    {
        return $this->invoiceUrl;
    }

    public function receiptUrl(): ?string
    {
        return $this->receiptUrl;
    }

    public function failureReason(): ?string
    {
        return $this->failureReason;
    }

    public function createdAt(): DateTimeValue
    {
        return $this->createdAt;
    }

    public function complete(?string $receiptUrl = null): void
    {
        $this->status = PaymentStatus::completed();
        $this->receiptUrl = $receiptUrl;
    }

    public function fail(string $reason): void
    {
        $this->status = PaymentStatus::failed();
        $this->failureReason = $reason;
    }

    public function refund(): void
    {
        $this->status = PaymentStatus::refunded();
    }
}
