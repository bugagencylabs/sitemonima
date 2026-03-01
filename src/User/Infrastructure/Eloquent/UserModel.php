<?php

namespace Domain\User\Infrastructure\Eloquent;

use Domain\Organization\Infrastructure\Eloquent\OrganizationModel;
use Domain\Shared\Infrastructure\Eloquent\BaseModel;
use Illuminate\Auth\Authenticatable;
use Illuminate\Auth\MustVerifyEmail;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Foundation\Auth\Access\Authorizable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class UserModel extends BaseModel implements
    AuthenticatableContract,
    AuthorizableContract,
    CanResetPasswordContract
{
    use Authenticatable, Authorizable, CanResetPassword, MustVerifyEmail;
    use HasApiTokens, Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'email',
        'password_hash',
        'name',
        'timezone',
        'email_verified_at',
    ];

    protected $hidden = [
        'password_hash',
        'remember_token',
    ];

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'email_verified_at' => 'datetime',
            'password_hash' => 'hashed',
        ]);
    }

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function organizations()
    {
        return $this->belongsToMany(OrganizationModel::class, 'organization_members', 'user_id', 'organization_id')
            ->withPivot('role', 'joined_at')
            ->withTimestamps();
    }

    public function ownedOrganizations()
    {
        return $this->hasMany(OrganizationModel::class, 'owner_id');
    }
}
