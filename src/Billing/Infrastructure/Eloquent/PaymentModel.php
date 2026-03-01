<?php

namespace Domain\Billing\Infrastructure\Eloquent;

use Domain\Organization\Infrastructure\Eloquent\OrganizationModel;
use Domain\Shared\Infrastructure\Eloquent\BaseModel;

class PaymentModel extends BaseModel
{
    protected $table = 'payments';

    protected $fillable = [
        'organization_id',
        'subscription_id',
        'amount_cents',
        'currency',
        'status',
        'payment_provider',
        'payment_provider_payment_id',
        'invoice_url',
        'receipt_url',
        'failure_reason',
    ];

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'amount_cents' => 'integer',
        ]);
    }

    public function organization()
    {
        return $this->belongsTo(OrganizationModel::class, 'organization_id');
    }

    public function subscription()
    {
        return $this->belongsTo(SubscriptionModel::class, 'subscription_id');
    }
}
