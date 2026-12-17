<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One run of "Scan database" on the Duplicates page. */
class CandidateDuplicateScan extends Model
{
    protected $fillable = ['user_id', 'checked_count', 'group_count', 'notes', 'finished_at'];

    protected $casts = [
        'notes' => 'array',
        'finished_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function groups(): HasMany
    {
        return $this->hasMany(CandidateDuplicateScanGroup::class, 'scan_id');
    }
}
