<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * A website shown in a showcase campaign tool's portfolio, filed under a
 * section such as "Governor campaigns". in_banner puts it in the top banners.
 */
class CampaignToolPortfolioItem extends Model implements AuditableContract
{
    use AuditsChanges;

    protected $fillable = [
        'campaign_tool_id', 'section', 'title', 'website_url', 'description',
        'preview_image', 'in_banner', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'in_banner' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function campaignTool(): BelongsTo
    {
        return $this->belongsTo(CampaignTool::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function previewUrl(): ?string
    {
        return $this->preview_image ? Storage::url($this->preview_image) : null;
    }

    /** "example.co.ke", for the card and the viewer's address bar. */
    public function host(): string
    {
        $host = (string) parse_url($this->website_url, PHP_URL_HOST);

        return preg_replace('/^www\./i', '', $host) ?: $this->website_url;
    }
}
