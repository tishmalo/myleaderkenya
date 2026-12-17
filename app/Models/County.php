<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class County extends Model implements AuditableContract
{
    use AuditsChanges;
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'bloc_id',
        'area',
        'population',
        'capital',
        'registered_voters',
        'postal_abbreviation',
        'image',
    ];

    public function bloc()
    {
        return $this->belongsTo(Bloc::class);
    }

    public function blocs()
    {
        return $this->belongsToMany(Bloc::class, 'bloc_county')->withTimestamps();
    }

    protected static function booted(): void
    {
        static::saving(function (self $county): void {
            if (blank($county->slug)) {
                $county->slug = static::uniqueSlug($county->name);
            }
        });
    }

    /**
     * "Nairobi County": the name with "County" added once, for headings.
     */
    public function countyLabel(): string
    {
        $name = trim((string) $this->name);

        return preg_match('/\bcounty$/i', $name) ? $name : $name.' County';
    }

    /** The county page heading and browser title, worded for search. */
    public function electionHeading(): string
    {
        return $this->countyLabel().' 2027 General Elections Aspirants';
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    private static function uniqueSlug(?string $name): string
    {
        $base = Str::slug((string) $name) ?: 'county';
        $slug = $base;
        $suffix = 1;

        while (static::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    public function constituencies()
    {
        return $this->hasMany(Constituency::class);
    }

    public function pollingStations()
    {
        return $this->hasMany(PollingStation::class, 'county', 'name');
    }
}