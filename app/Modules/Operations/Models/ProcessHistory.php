<?php

namespace App\Modules\Operations\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Models\OrganizationUnit;

class ProcessHistory extends Model
{
    protected $fillable = [
        'tenant_id',
        'process_id',
        'user_id',
        'action_type',
        'origin_unit_id',
        'destination_unit_id',
        'status',
        'observation',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function process(): BelongsTo
    {
        return $this->belongsTo(Process::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function originUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationUnit::class, 'origin_unit_id');
    }

    public function destinationUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationUnit::class, 'destination_unit_id');
    }
}
