<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class StatusPage extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'organization_id',
        'slug',
        'title',
        'description',
        'logo_url',
        'is_public',
        'custom_css',
    ];

    protected $casts = [
        'is_public' => 'boolean',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function monitors(): BelongsToMany
    {
        return $this->belongsToMany(Monitor::class, 'status_page_monitor')
            ->withPivot(['display_order', 'show_uptime'])
            ->orderByPivot('display_order');
    }

    public function isPublic(): bool
    {
        return $this->is_public;
    }

    public function url(): string
    {
        return config('app.status_page_url') . '/' . $this->slug;
    }
}
