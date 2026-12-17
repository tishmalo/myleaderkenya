<?php

namespace App\Support;

use App\Models\Bloc;
use App\Models\Position;
use Illuminate\Support\Str;

/**
 * Builds the public aspirant listing URL. A listing scoped to a position,
 * region (bloc), county, constituency or ward gets a readable path such as
 * /aspirants/mp/nairobi/dagoretti-north or /aspirants/governor/region/mt-kenya
 * instead of a query string like ?position=4&bloc=3. A search, party or
 * country filter keeps the query form, because it has no readable path.
 */
final class AspirantUrl
{
    public const POSITION_SLUGS = [
        'president',
        'presidential',
        'governor',
        'senator',
        'women-rep',
        'woman-rep',
        'women-representative',
        'woman-representative',
        'mp',
        'member-of-parliament',
        'mca',
        'member-of-county-assembly',
    ];

    public static function for(array $filters): string
    {
        $position = self::positionSlug($filters['position'] ?? null);
        $county = trim((string) ($filters['county'] ?? ''));
        $constituency = trim((string) ($filters['constituency'] ?? ''));
        $ward = trim((string) ($filters['ward'] ?? ''));

        // A county already narrows the listing more than its region does.
        $bloc = $county === '' ? self::blocSlug($filters['bloc'] ?? null) : null;

        $readable = blank($filters['candidate'] ?? null)
            && blank($filters['search'] ?? null)
            && blank($filters['political_party'] ?? null)
            && blank($filters['country'] ?? null)
            && blank($filters['latest'] ?? null)
            && (blank($filters['position'] ?? null) || $position !== null)
            && (blank($filters['bloc'] ?? null) || $county !== '' || $bloc !== null)
            && ($constituency === '' || $county !== '')
            && ($ward === '' || $constituency !== '');

        $area = array_filter([
            'county' => $county === '' ? null : Str::slug($county),
            'constituency' => $constituency === '' ? null : Str::slug($constituency),
            'ward' => $ward === '' ? null : Str::slug($ward),
        ]);

        // Region listings: /aspirants/region/mt-kenya and
        // /aspirants/governor/region/mt-kenya.
        if ($readable && $bloc !== null) {
            return $position !== null
                ? route('aspirants.public.position-region', ['position' => $position, 'bloc' => $bloc])
                : route('aspirants.public.region', ['bloc' => $bloc]);
        }

        if ($readable && $position !== null) {
            return route('aspirants.public.area', ['position' => $position] + $area);
        }

        // County listings: /aspirants/county/nairobi,
        // /aspirants/county/nairobi/dagoretti-north and its wards.
        if ($readable && $area !== []) {
            return route('aspirants.public.county', $area);
        }

        return route('aspirants.public', array_filter(
            $filters,
            fn ($value): bool => $value !== null && $value !== '' && ! is_array($value),
        ));
    }

    public static function blocSlug(mixed $bloc): ?string
    {
        if ($bloc instanceof Bloc) {
            return Str::slug((string) $bloc->name);
        }

        if (blank($bloc) || ! is_numeric($bloc)) {
            return null;
        }

        $slug = self::blocSlugForId((int) $bloc);

        return $slug === '' ? null : $slug;
    }

    /**
     * The bloc id for a region slug from the URL, or null when none matches.
     */
    public static function blocIdForSlug(string $slug): ?int
    {
        $bloc = Bloc::query()
            ->get(['id', 'name'])
            ->first(fn (Bloc $bloc): bool => Str::slug($bloc->name) === $slug);

        return $bloc?->id;
    }

    public static function positionSlug(mixed $position): ?string
    {
        if (is_object($position)) {
            $position = $position->name ?? '';
        }

        if (blank($position)) {
            return null;
        }

        if (is_numeric($position)) {
            $slug = self::positionSlugForId((int) $position);
        } else {
            $slug = Str::slug((string) $position);
        }

        return in_array($slug, self::POSITION_SLUGS, true) ? $slug : null;
    }

    /**
     * Memoised for the current request only (once() is flushed between
     * requests and tests), so a renamed position or bloc is never stale.
     */
    private static function positionSlugForId(int $id): string
    {
        return once(fn (): string => Str::slug((string) Position::query()->whereKey($id)->value('name')));
    }

    private static function blocSlugForId(int $id): string
    {
        return once(fn (): string => Str::slug((string) Bloc::query()->whereKey($id)->value('name')));
    }
}
