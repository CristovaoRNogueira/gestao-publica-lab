<?php

namespace App\Modules\Operations\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Models\User;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Models\OrganizationUnit;

class Action extends Model
{
    protected $fillable = [
        'tenant_id',
        'organization_unit_id',
        'user_id',
        'title',
        'description',
        'status',
        'priority',
        'due_date',
        'completed_at',
    ];

    protected $casts = [
        'due_date' => 'date:Y-m-d',
        'completed_at' => 'datetime',
    ];

    protected $appends = ['due_date_local'];

    public function getDueDateLocalAttribute()
    {
        if (!$this->due_date) return null;
        return $this->due_date->format('Y-m-d');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function organizationUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationUnit::class);
    }

    public function responsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'action_participants');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ActionAttachment::class);
    }

    public function process(): HasOne
    {
        return $this->hasOne(Process::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ActionHistory::class);
    }

    public function occurrences(): HasMany
    {
        return $this->hasMany(ActionOccurrence::class)->orderBy('start_at');
    }
}
