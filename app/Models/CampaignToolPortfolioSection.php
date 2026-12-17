<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * A section of a showcase tool's portfolio, such as "Governor campaigns".
 * Websites are filed under one by name; the sort order is the page order.
 */
class CampaignToolPortfolioSection extends Model implements AuditableContract
{
    use AuditsChanges;

    protected $fillable = ['campaign_tool_id', 'name', 'sort_order'];

    protected $casts = ['sort_order' => 'integer'];

    public function campaignTool(): BelongsTo
    {
        return $this->belongsTo(CampaignTool::class);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }
}
