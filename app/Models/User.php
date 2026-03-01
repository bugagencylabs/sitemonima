<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasUuids, Notifiable;

    protected $fillable = [
        'email',
        'password_hash',
        'name',
        'timezone',
        'email_verified_at',
        'is_admin',
        'is_system_admin',
    ];

    protected $hidden = [
        'password_hash',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_admin' => 'boolean',
        'is_system_admin' => 'boolean',
    ];

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'organization_members')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function ownedOrganizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'organization_members')
            ->wherePivot('role', 'owner');
    }

    public function isOwnerOf(Organization $organization): bool
    {
        return $this->organizations()
            ->where('organization_id', $organization->id)
            ->wherePivot('role', 'owner')
            ->exists();
    }

    public function isAdminOf(Organization $organization): bool
    {
        return $this->organizations()
            ->where('organization_id', $organization->id)
            ->whereIn('role', ['owner', 'admin'])
            ->exists();
    }

    /**
     * Check if user is a system administrator
     */
    public function isSystemAdmin(): bool
    {
        return $this->is_system_admin === true;
    }

    /**
     * Check if user is any kind of admin
     */
    public function isAdmin(): bool
    {
        return $this->is_admin === true || $this->is_system_admin === true;
    }
}
