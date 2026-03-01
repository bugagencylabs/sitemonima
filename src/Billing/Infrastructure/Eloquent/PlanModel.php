<?php

namespace Domain\Billing\Infrastructure\Eloquent;

use Domain\Shared\Infrastructure\Eloquent\BaseModel;

class PlanModel extends BaseModel
{
    protected $table = 'plans';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'price_cents',
        'interval',
        'max_monitors',
        'max_users',
        'max_status_pages',
        'check_interval_minutes',
        'custom_branding',
        'is_active',
    ];

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'price_cents' => 'integer',
            'max_monitors' => 'integer',
            'max_users' => 'integer',
            'max_status_pages' => 'integer',
            'check_interval_minutes' => 'integer',
            'custom_branding' => 'boolean',
            'is_active' => 'boolean',
        ]);
    }

    public function subscriptions()
    {
        return $this->hasMany(SubscriptionModel::class, 'plan_id');
    }
}
