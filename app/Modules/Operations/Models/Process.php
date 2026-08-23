<?php

namespace App\Modules\Operations\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\User;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Models\OrganizationUnit;

class Process extends Model
{
    protected $fillable = [
        'tenant_id',
        'action_id',
        'protocol',
        'subject',
        'description',
        'interested_party',
        'origin_unit_id',
        'current_unit_id',
        'current_user_id',
        'status',
        'completed_at',
    ];

    protected $casts = [
        'completed_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function action(): BelongsTo
    {
        return $this->belongsTo(Action::class);
    }

    public function originUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationUnit::class, 'origin_unit_id');
    }

    public function currentUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationUnit::class, 'current_unit_id');
    }

    public function currentUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'current_user_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ProcessDocument::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ProcessHistory::class);
    }
}
