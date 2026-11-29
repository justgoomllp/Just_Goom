<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @author KP PATEL
 */
class AgentAssignmentLog extends Model
{
    public const ACTION_ASSIGN = 'assign';

    public const ACTION_REASSIGN = 'reassign';

    protected $fillable = [
        'customer_id',
        'agent_id',
        'assigned_by',
        'profile_percent',
        'action',
    ];

    protected $casts = [
        'profile_percent' => 'integer',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
