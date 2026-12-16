<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class AspirantFundingAccount extends Model implements AuditableContract
{
    use AuditsChanges;

    public const STATUSES = ['requested', 'active', 'paused', 'closed'];

    protected $fillable = [
        'candidate_id', 'status', 'pitch', 'goal_amount', 'admin_note',
        'requested_by', 'requested_at', 'activated_by', 'activated_at',
    ];

    protected $casts = [
        'goal_amount' => 'integer',
        'requested_at' => 'datetime',
        'activated_at' => 'datetime',
    ];

    /** The newest agreement the aspirant signed, for any version. */
    public function latestAgreement(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(AspirantFundingAgreement::class, 'candidate_id', 'candidate_id')->latestOfMany('signed_at');
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function activator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'activated_by');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
