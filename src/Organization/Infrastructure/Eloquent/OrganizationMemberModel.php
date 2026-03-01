<?php

namespace Domain\Organization\Infrastructure\Eloquent;

use Domain\Shared\Infrastructure\Eloquent\BaseModel;
use Domain\User\Infrastructure\Eloquent\UserModel;

class OrganizationMemberModel extends BaseModel
{
    protected $table = 'organization_members';

    protected $fillable = [
        'organization_id',
        'user_id',
        'role',
        'joined_at',
    ];

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'joined_at' => 'datetime',
        ]);
    }

    public function organization()
    {
        return $this->belongsTo(OrganizationModel::class, 'organization_id');
    }

    public function user()
    {
        return $this->belongsTo(UserModel::class, 'user_id');
    }
}
