<?php

namespace Domain\Billing\Infrastructure\Eloquent;

use Domain\Organization\Infrastructure\Eloquent\OrganizationModel;
use Domain\Shared\Infrastructure\Eloquent\BaseModel;

class SubscriptionModel extends BaseModel
{
    protected $table = 'subscriptions';

    protected $fillable = [
        'organization_id',
        'plan_id',
        'status',
        'current_period_start',
        'current_period_end',
        'canceled_at',
        'payment_provider',
        'payment_provider_subscription_id',
        'trial_ends_at',
    ];

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'current_period_start' => 'datetime',
            'current_period_end' => 'datetime',
            'canceled_at' => 'datetime',
            'trial_ends_at' => 'datetime',
        ]);
    }

    public function organization()
    {
        return $this->belongsTo(OrganizationModel::class, 'organization_id');
    }

    public function plan()
    {
        return $this->belongsTo(PlanModel::class, 'plan_id');
    }

    public function payments()
    {
        return $this->hasMany(PaymentModel::class, 'subscription_id');
    }
}
