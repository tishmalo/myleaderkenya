<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class AspirantContribution extends Model implements AuditableContract
{
    use AuditsChanges;

    protected $fillable = [
        'candidate_id', 'user_id', 'reference', 'tracking_token', 'contributor_name',
        'contributor_phone', 'contributor_email', 'is_anonymous', 'message', 'channel',
        'amount', 'fees_total', 'net_amount', 'fee_breakdown', 'currency', 'status',
        'payment_ref', 'checkout_request_id', 'transaction_code', 'result_desc', 'gateway_charges', 'checkout_url',
        'gateway_response', 'last_checked_at', 'paid_at', 'notified_at',
    ];

    protected $casts = [
        'is_anonymous' => 'boolean',
        'amount' => 'decimal:2',
        'fees_total' => 'decimal:2',
        'net_amount' => 'decimal:2',
        'gateway_charges' => 'decimal:2',
        'fee_breakdown' => 'array',
        'gateway_response' => 'array',
        'last_checked_at' => 'datetime',
        'paid_at' => 'datetime',
        'notified_at' => 'datetime',
    ];

    protected $hidden = ['tracking_token', 'gateway_response'];

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(ContributionAllocation::class);
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->where('status', 'paid');
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function displayName(): string
    {
        return $this->is_anonymous ? 'Anonymous supporter' : $this->contributor_name;
    }

    public function channelLabel(): string
    {
        return config('funding.channels.'.$this->channel.'.label', ucfirst($this->channel));
    }

    public function maskedPhone(): string
    {
        $phone = (string) $this->contributor_phone;

        return strlen($phone) > 6 ? substr($phone, 0, 5).str_repeat('*', strlen($phone) - 8).substr($phone, -3) : $phone;
    }
}
