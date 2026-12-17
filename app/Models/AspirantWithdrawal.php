<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class AspirantWithdrawal extends Model implements AuditableContract
{
    use AuditsChanges;

    // Statuses that hold money back from the aspirant's available balance.
    public const COMMITTED = ['pending', 'approved', 'paid'];

    protected $fillable = [
        'candidate_id', 'requested_by', 'amount', 'fees_total', 'fee_breakdown', 'net_amount', 'usage_category', 'usage_description',
        'payout_method', 'payout_account', 'status', 'admin_note', 'reviewed_by',
        'reviewed_at', 'payout_reference', 'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'fees_total' => 'decimal:2',
        'fee_breakdown' => 'array',
        'net_amount' => 'decimal:2',
        'reviewed_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    /**
     * What the aspirant actually receives after withdrawal fees.
     */
    public function payoutAmount(): float
    {
        return round((float) ($this->net_amount ?? $this->amount), 2);
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(AspirantWithdrawalReceipt::class)->latest();
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(ContributionAllocation::class);
    }

    public function usageLabel(): string
    {
        return config('funding.usage_categories.'.$this->usage_category, ucfirst((string) $this->usage_category));
    }

    public function payoutMethodLabel(): string
    {
        return config('funding.payout_methods.'.$this->payout_method, ucfirst((string) $this->payout_method));
    }
}
