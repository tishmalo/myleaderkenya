<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PoliticalParty extends Model implements AuditableContract
{
    use AuditsChanges;
    use HasFactory;

    protected $fillable = [
        'name', 'slug', 'abbreviation', 'logo', 'brand_color', 'excerpt', 'content',
        'website_url', 'phone_1', 'phone_2', 'email_1', 'email_2',
        'meta_title', 'meta_description', 'status', 'sort_order',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (PoliticalParty $party) {
            if (empty($party->slug)) {
                $party->slug = Str::slug($party->name);
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function coalitions()
    {
        return $this->belongsToMany(Coalition::class, 'coalition_political_party');
    }

    public function videos()
    {
        return $this->belongsToMany(Video::class)->withTimestamps();
    }

    public function newsArticles()
    {
        return $this->belongsToMany(NewsArticle::class, 'news_article_political_party');
    }

    public function officials()
    {
        return $this->belongsToMany(User::class, 'political_party_user')->withPivot('role', 'status')->withTimestamps();
    }

    public function tokenWallet()
    {
        return $this->hasOne(PoliticalPartyTokenWallet::class);
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(Candidate::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function getNavTitleAttribute(): string
    {
        return $this->abbreviation ?: $this->name;
    }
}
