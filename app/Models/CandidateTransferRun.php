<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

use Illuminate\Database\Eloquent\Model;

class CandidateTransferRun extends Model implements AuditableContract
{
    use AuditsChanges;

    protected $fillable = [
        'type', 'status', 'requested_by', 'source_path', 'source_name', 'result_path', 'download_name',
        'filters', 'include_images', 'imported_count', 'linked_count', 'skipped_count', 'duplicate_count', 'exported_count',
        'errors', 'error_message', 'started_at', 'completed_at',
    ];

    /** The admin who started the job. */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /** Statuses of a job that has not finished yet. */
    public const ACTIVE_STATUSES = ['pending', 'running'];

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE_STATUSES, true);
    }

    protected function casts(): array
    {
        return [
            'filters' => 'array',
            'include_images' => 'boolean',
            'errors' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }
}