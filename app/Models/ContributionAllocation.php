<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContributionAllocation extends Model
{
    protected $fillable = ['aspirant_contribution_id', 'aspirant_withdrawal_id', 'amount'];

    protected $casts = ['amount' => 'decimal:2'];

    public function contribution(): BelongsTo
    {
        return $this->belongsTo(AspirantContribution::class, 'aspirant_contribution_id');
    }

    public function withdrawal(): BelongsTo
    {
        return $this->belongsTo(AspirantWithdrawal::class, 'aspirant_withdrawal_id');
    }
}
