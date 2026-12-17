<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class CampaignTool extends Model implements AuditableContract
{
    use AuditsChanges;
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'nav_label',
        'excerpt',
        'content',
        'featured_image',
        'meta_title',
        'meta_description',
        'status',
        'is_showcase',
        'sort_order',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_showcase' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (CampaignTool $campaignTool) {
            if (empty($campaignTool->slug)) {
                $campaignTool->slug = Str::slug($campaignTool->title);
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    /** Showcase services (such as web design) are listed first. */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderByDesc('is_showcase')->orderBy('sort_order')->orderBy('title');
    }

    public function portfolioItems(): HasMany
    {
        return $this->hasMany(CampaignToolPortfolioItem::class)->ordered();
    }

    /** The portfolio's sections, in page order, picked from when adding a website. */
    public function portfolioSections(): HasMany
    {
        return $this->hasMany(CampaignToolPortfolioSection::class)->ordered();
    }

    public function featureRequests(): HasMany
    {
        return $this->hasMany(CampaignToolRequest::class);
    }
    public function packages(): HasMany
    {
        return $this->hasMany(CampaignToolPackage::class)->ordered();
    }
    public function getNavTitleAttribute(): string
    {
        return $this->nav_label ?: $this->title;
    }
}
