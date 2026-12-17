<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use App\Support\VideoSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class Video extends Model implements AuditableContract
{
    use AuditsChanges;

    public const SOURCE_UPLOAD = 'upload';

    public const SOURCE_LINK = 'link';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    /**
     * Prefix of the cached side-rail video lists (one per list size).
     */
    public const RAIL_CACHE_KEY = 'videos.rail.';

    protected static function booted(): void
    {
        $forgetRail = function (): void {
            foreach (range(1, 4) as $limit) {
                Cache::forget(self::RAIL_CACHE_KEY.$limit);
            }
        };

        static::saved($forgetRail);
        static::deleted($forgetRail);
    }

    protected $fillable = [
        'title', 'slug', 'description', 'source_type', 'file_path', 'file_mime', 'url',
        'provider', 'embed_id', 'thumbnail_path', 'recorded_on', 'status', 'published_at',
        'created_by',
    ];

    protected $casts = [
        'recorded_on' => 'date',
        'published_at' => 'datetime',
        'views' => 'integer',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function candidates(): BelongsToMany
    {
        return $this->belongsToMany(Candidate::class)->withTimestamps();
    }

    public function politicalParties(): BelongsToMany
    {
        return $this->belongsToMany(PoliticalParty::class)->withTimestamps();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    /**
     * Newest first by the day the video is from, then by when it was added.
     */
    public function scopeTimeline(Builder $query): Builder
    {
        return $query->orderByDesc('recorded_on')->orderByDesc('id');
    }

    public function isUpload(): bool
    {
        return $this->source_type === self::SOURCE_UPLOAD;
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    /**
     * The address of the playable file: an uploaded file or a direct link.
     */
    public function fileUrl(): ?string
    {
        if ($this->isUpload()) {
            return $this->file_path ? Storage::disk('public')->url($this->file_path) : null;
        }

        return $this->provider === VideoSource::FILE ? $this->url : null;
    }

    public function embedUrl(): ?string
    {
        return $this->isUpload() ? null : VideoSource::embedUrl($this->provider, $this->embed_id, $this->url);
    }

    public function thumbnailUrl(): ?string
    {
        if ($this->thumbnail_path) {
            return Storage::disk('public')->url($this->thumbnail_path);
        }

        return VideoSource::thumbnailUrl($this->provider, $this->embed_id);
    }

    public function providerLabel(): string
    {
        return $this->isUpload() ? 'Uploaded video' : VideoSource::label($this->provider);
    }
}
