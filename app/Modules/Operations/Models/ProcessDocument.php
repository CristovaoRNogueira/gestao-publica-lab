<?php

namespace App\Modules\Operations\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;
use App\Modules\Tenancy\Models\Tenant;

class ProcessDocument extends Model
{
    protected $fillable = [
        'tenant_id',
        'process_id',
        'user_id',
        'file_path',
        'original_name',
        'mime_type',
        'size',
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
}
