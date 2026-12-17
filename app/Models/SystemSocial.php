<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/** One of the site's own social accounts or pages, shown on the home page. */
class SystemSocial extends Model implements AuditableContract
{
    use AuditsChanges;

    protected $fillable = ['platform', 'label', 'url', 'is_active', 'sort_order'];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /** Switched on and with a link: what the public sees. */
    public function scopeShown(Builder $query): Builder
    {
        return $query->where('is_active', true)->whereNotNull('url')->where('url', '!=', '');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function icon(): string
    {
        return (string) config("socials.platforms.{$this->platform}.icon", 'fas fa-link');
    }
}
