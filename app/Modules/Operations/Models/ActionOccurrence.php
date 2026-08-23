<?php

namespace App\Modules\Operations\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActionOccurrence extends Model
{
    protected $fillable = [
        'action_id',
        'start_at',
        'end_at',
        'all_day',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'all_day' => 'boolean',
    ];

    protected $appends = ['start_at_local', 'end_at_local'];

    public function getStartAtLocalAttribute()
    {
        if (!$this->start_at) return null;
        $tz = app(\App\Modules\Tenancy\Context\TenantContext::class)->getTenant()?->timezone ?? 'America/Sao_Paulo';
        return \Illuminate\Support\Carbon::parse($this->start_at)->timezone($tz)->format('Y-m-d\TH:i');
    }

    public function getEndAtLocalAttribute()
    {
        if (!$this->end_at) return null;
        $tz = app(\App\Modules\Tenancy\Context\TenantContext::class)->getTenant()?->timezone ?? 'America/Sao_Paulo';
        return \Illuminate\Support\Carbon::parse($this->end_at)->timezone($tz)->format('Y-m-d\TH:i');
    }

    public function action(): BelongsTo
    {
        return $this->belongsTo(Action::class);
    }
}
