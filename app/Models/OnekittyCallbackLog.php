<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One call to the OneKitty callback URL and what the site did with it.
 */
class OnekittyCallbackLog extends Model
{
    public const UPDATED_AT = null;

    public const RESULTS = [
        'paid' => 'Recorded as paid',
        'failed' => 'Recorded as failed',
        'already-paid' => 'Already paid (repeat)',
        'mismatch' => 'Amount did not match',
        'forbidden' => 'Rejected: wrong or missing token',
        'unknown' => 'No matching contribution',
        'ignored' => 'For another kitty',
        'error' => 'Error while recording (see laravel.log)',
    ];

    protected $fillable = ['result', 'reference', 'result_code', 'aspirant_contribution_id', 'ip_address', 'payload'];

    protected $casts = ['payload' => 'array'];

    public function contribution(): BelongsTo
    {
        return $this->belongsTo(AspirantContribution::class, 'aspirant_contribution_id');
    }

    public function resultLabel(): string
    {
        return self::RESULTS[$this->result] ?? ucfirst($this->result);
    }
}
