<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Aspirants a database scan thinks are the same person, and why. */
class CandidateDuplicateScanGroup extends Model
{
    /** reason => what the admin sees, strongest first. */
    public const REASONS = [
        'phone' => 'Same phone number',
        'email' => 'Same email address',
        'reordered' => 'Same names in another order, or with a title or initial',
        'spacing' => 'Same name with different spacing',
        'subset' => 'One name is a shorter version of the other',
        'similar' => 'Similar spelling',
    ];

    protected $fillable = ['scan_id', 'reasons', 'score', 'dismissed_at'];

    protected $casts = [
        'reasons' => 'array',
        'dismissed_at' => 'datetime',
    ];

    public function scan(): BelongsTo
    {
        return $this->belongsTo(CandidateDuplicateScan::class, 'scan_id');
    }

    public function candidates(): BelongsToMany
    {
        return $this->belongsToMany(Candidate::class, 'candidate_duplicate_scan_members', 'group_id', 'member_id');
    }
}
