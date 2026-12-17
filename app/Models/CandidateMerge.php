<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A record of one duplicate aspirant merged into another; also lets the
 * merged-away profile's old links find the kept one.
 */
class CandidateMerge extends Model
{
    protected $fillable = [
        'kept_candidate_id', 'merged_candidate_id', 'merged_name', 'merged_slug', 'moved', 'merged_by',
    ];

    protected $casts = [
        'moved' => 'array',
    ];

    public function keptCandidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class, 'kept_candidate_id');
    }

    public function mergedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'merged_by');
    }
}
