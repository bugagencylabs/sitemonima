<?php

namespace Domain\Organization\Infrastructure\Eloquent;

use Domain\Billing\Infrastructure\Eloquent\SubscriptionModel;
use Domain\Monitoring\Infrastructure\Eloquent\MonitorModel;
use Domain\Shared\Infrastructure\Eloquent\BaseModel;
use Domain\User\Infrastructure\Eloquent\UserModel;

class OrganizationModel extends BaseModel
{
    protected $table = 'organizations';

    protected $fillable = [
        'name',
        'slug',
        'status',
        'billing_email',
        'logo_url',
        'owner_id',
    ];

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'custom_branding' => 'boolean',
        ]);
    }

    public function owner()
    {
        return $this->belongsTo(UserModel::class, 'owner_id');
    }

    public function members()
    {
        return $this->belongsToMany(UserModel::class, 'organization_members', 'organization_id', 'user_id')
            ->withPivot('id', 'role', 'joined_at')
            ->withTimestamps();
    }

    public function monitors()
    {
        return $this->hasMany(MonitorModel::class, 'organization_id');
    }

    public function subscription()
    {
        return $this->hasOne(SubscriptionModel::class, 'organization_id');
    }
}
