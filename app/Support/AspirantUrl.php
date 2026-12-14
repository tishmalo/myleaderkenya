<?php

namespace App\Support;

use App\Models\Position;
use Illuminate\Support\Str;

/**
 * Builds the public aspirant listing URL. A listing scoped to a position, or
 * a position plus a county or constituency, gets a readable path such as
 * /aspirants/mp/nairobi/dagoretti-north instead of a long query string.
 * Any other filter (search, party, country, ward, bloc-only) keeps the query
 * form, because it has no readable path.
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

    /**
     * @var array<int, string>
     */
    private static array $positionSlugsById = [];

    public static function for(array $filters): string
    {
        $position = self::positionSlug($filters['position'] ?? null);
        $county = trim((string) ($filters['county'] ?? ''));
        $constituency = trim((string) ($filters['constituency'] ?? ''));
        $ward = trim((string) ($filters['ward'] ?? ''));

        $readable = blank($filters['candidate'] ?? null)
            && blank($filters['search'] ?? null)
            && blank($filters['political_party'] ?? null)
            && blank($filters['country'] ?? null)
            && blank($filters['latest'] ?? null)
            && (blank($filters['bloc'] ?? null) || $county !== '')
            && $ward === ''
            && ($constituency === '' || $county !== '');

        if ($position !== null && $readable) {
            $params = ['position' => $position];

            if ($county !== '') {
                $params['county'] = Str::slug($county);
            }

            if ($constituency !== '') {
                $params['constituency'] = Str::slug($constituency);
            }

            return route('aspirants.public.area', $params);
        }

        // County-only listings: /aspirants/county/nairobi and
        // /aspirants/county/nairobi/dagoretti-north.
        if ($readable && $county !== '') {
            $params = ['county' => Str::slug($county)];

            if ($constituency !== '') {
                $params['constituency'] = Str::slug($constituency);
            }

            return route('aspirants.public.county', $params);
        }

        return route('aspirants.public', array_filter(
            $filters,
            fn ($value): bool => $value !== null && $value !== '' && ! is_array($value),
        ));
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
            $id = (int) $position;
            $slug = self::$positionSlugsById[$id]
                ??= Str::slug((string) Position::query()->whereKey($id)->value('name'));
        } else {
            $slug = Str::slug((string) $position);
        }

        return in_array($slug, self::POSITION_SLUGS, true) ? $slug : null;
    }
}
