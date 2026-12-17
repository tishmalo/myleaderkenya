<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A signed Aspirant Code of Conduct and Campaign Funds Undertaking. `body`
 * is the agreement text exactly as it was signed; `content_hash` is its
 * SHA-256, printed on the copy so it can be checked later.
 */
class AspirantFundingAgreement extends Model
{
    protected $fillable = [
        'candidate_id', 'user_id', 'funding_account_id', 'version', 'signed_name',
        'signed_at', 'ip_address', 'user_agent', 'content_hash', 'body',
    ];

    protected $casts = [
        'signed_at' => 'datetime',
    ];

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function fundingAccount(): BelongsTo
    {
        return $this->belongsTo(AspirantFundingAccount::class, 'funding_account_id');
    }

    public function isIntact(): bool
    {
        return hash_equals($this->content_hash, hash('sha256', $this->body));
    }
}
