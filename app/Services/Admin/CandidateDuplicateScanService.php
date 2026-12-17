<?php

namespace App\Services\Admin;

use App\Contracts\Repositories\Admin\CandidateDuplicateScanRepositoryInterface;
use App\Models\Candidate;
use App\Models\CandidateDuplicateScan;
use App\Models\CandidateDuplicateScanGroup;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * "Scan database" on the Duplicates page: looks through every aspirant for
 * the same person entered more than once, beyond the exact same-name check
 * imports already do. Matches are grouped so an admin can merge or delete
 * the copies, or mark them as different people.
 */
class CandidateDuplicateScanService
{
    /** Words dropped before comparing names: titles people are entered with. */
    private const TITLES = [
        'hon', 'honourable', 'honorable', 'mheshimiwa', 'mhe', 'dr', 'doctor', 'eng', 'engineer', 'prof', 'professor',
        'mr', 'mrs', 'ms', 'miss', 'madam', 'rev', 'reverend', 'pastor', 'bishop', 'amb', 'ambassador', 'he', 'sen',
        'senator', 'gen', 'general', 'col', 'capt', 'captain', 'cpa', 'adv', 'advocate', 'sir', 'arch', 'architect',
    ];

    /** A phone number or email on more aspirants than this is a placeholder, not evidence. */
    private const SHARED_LIMIT = 6;

    /** Similar-spelling buckets bigger than this are too common a name to judge. */
    private const BUCKET_LIMIT = 12;

    private const SCORES = ['phone' => 8, 'email' => 8, 'reordered' => 4, 'spacing' => 4, 'subset' => 2, 'similar' => 1];

    public function __construct(private CandidateDuplicateScanRepositoryInterface $scans) {}

    public function latest(): ?CandidateDuplicateScan
    {
        return $this->scans->latestScan();
    }

    public function groups(CandidateDuplicateScan $scan, array $filters): LengthAwarePaginator
    {
        return $this->scans->openGroups($scan, $filters);
    }

    public function openCount(CandidateDuplicateScan $scan): int
    {
        return $this->scans->openGroupCount($scan);
    }

    public function dismiss(CandidateDuplicateScanGroup $group, ?User $by): int
    {
        return $this->scans->dismiss($group, $by?->id);
    }

    public function scan(?User $by = null): CandidateDuplicateScan
    {
        @set_time_limit(600);

        $distinct = $this->scans->distinctPairs();
        $people = [];      // id => ['sorted' => words A-Z, 'position' => id|null, 'county' => lower-case|'']
        $buckets = [       // evidence type => bucket key => ids
            'phone' => [], 'email' => [], 'reordered' => [], 'spacing' => [], 'similar' => [], 'short' => [], 'long' => [],
        ];
        $nameKeys = [];
        $checked = 0;

        foreach ($this->scans->scannableCandidates() as $candidate) {
            $checked++;
            $id = (int) $candidate->id;
            $nameKeys[$id] = (string) ($candidate->name_key ?: Candidate::nameKey((string) $candidate->name));
            $tokens = self::nameTokens((string) $candidate->name);

            foreach (array_unique(array_filter(array_map(
                [self::class, 'normalisePhone'], [$candidate->phone, $candidate->phone_1, $candidate->phone_2]
            ))) as $phone) {
                $buckets['phone'][$phone][] = $id;
            }
            foreach (array_unique(array_filter(array_map(
                fn ($e) => ($e = mb_strtolower(trim((string) $e))) !== '' && str_contains($e, '@') ? $e : null,
                [$candidate->email, $candidate->email_1, $candidate->email_2]
            ))) as $email) {
                $buckets['email'][$email][] = $id;
            }

            // "Abdirahman Husseinweytan Mohamed" and "Abdirahman Hussein Weytan Mohamed": the same letters.
            $joined = implode('', $tokens);
            if (strlen($joined) >= 8 && count($tokens) >= 2) {
                $buckets['spacing'][$joined][] = $id;
            }

            // Single names ("Kamau") are far too common to compare.
            if (count($tokens) < 2) {
                continue;
            }
            $sorted = $tokens;
            sort($sorted);
            $people[$id] = [
                'sorted' => implode(' ', $sorted),
                'position' => $candidate->position_id ? (int) $candidate->position_id : null,
                'county' => mb_strtolower(trim((string) $candidate->county)),
            ];
            $buckets['reordered'][$people[$id]['sorted']][] = $id;
            $buckets['similar'][implode(' ', array_map('metaphone', $sorted))][] = $id;

            // "Evanson Nthiga" against "Evanson Nthiga Muthuri": every shorter form of a longer name.
            if (count($sorted) <= 5) {
                $buckets['short'][$people[$id]['sorted']][] = $id;
            }
            if (count($sorted) >= 3 && count($sorted) <= 6) {
                foreach (self::shorterFormsOf($sorted) as $form) {
                    $buckets['long'][$form][] = $id;
                }
            }
        }

        // Records whose position or county clearly disagree are different people with similar names.
        $agree = function (int $a, int $b) use ($people): bool {
            $x = $people[$a];
            $y = $people[$b];

            return ! ($x['position'] && $y['position'] && $x['position'] !== $y['position'])
                && ! ($x['county'] !== '' && $y['county'] !== '' && $x['county'] !== $y['county']);
        };

        $links = [];   // "a-b" => [types]
        $notes = [];
        $link = function (int $a, int $b, string $type) use (&$links, $distinct, $nameKeys): void {
            if ($a === $b) {
                return;
            }
            [$a, $b] = $a < $b ? [$a, $b] : [$b, $a];
            if (isset($distinct[$a.'-'.$b])) {
                return;
            }
            // Exactly the same name is the Same name tab's job, unless contacts also match.
            if (in_array($type, ['reordered', 'spacing', 'subset', 'similar'], true) && $nameKeys[$a] === $nameKeys[$b]) {
                return;
            }
            $links[$a.'-'.$b][$type] = true;
        };

        foreach (['phone' => 'phone number', 'email' => 'email address'] as $type => $label) {
            foreach ($buckets[$type] as $value => $ids) {
                $ids = array_values(array_unique($ids));
                if (count($ids) < 2) {
                    continue;
                }
                if (count($ids) > self::SHARED_LIMIT) {
                    $notes[] = sprintf('A %s (%s) is on %d aspirants, so it looks like a placeholder and was not used to match them.',
                        $label, $type === 'phone' ? 'ending '.substr($value, -3) : self::maskEmail($value), count($ids));

                    continue;
                }
                self::eachPair($ids, fn ($a, $b) => $link($a, $b, $type));
            }
        }

        // Same words, or same letters: strong enough to match whatever the position or county.
        foreach (['reordered', 'spacing'] as $type) {
            foreach ($buckets[$type] as $ids) {
                if (count($ids) >= 2 && count($ids) <= self::BUCKET_LIMIT) {
                    self::eachPair($ids, fn ($a, $b) => $link($a, $b, $type));
                }
            }
        }

        foreach ($buckets['similar'] as $ids) {
            if (count($ids) < 2) {
                continue;
            }
            // A common sound-alike name: compare within each county only.
            $groups = count($ids) <= self::BUCKET_LIMIT
                ? [$ids]
                : array_values(collect($ids)->groupBy(fn ($id) => $people[$id]['county'])->map->all()->all());
            foreach ($groups as $group) {
                if (count($group) < 2 || count($group) > self::BUCKET_LIMIT) {
                    continue;
                }
                self::eachPair($group, function ($a, $b) use ($people, $link, $agree) {
                    $x = self::collapseDoubles($people[$a]['sorted']);
                    $y = self::collapseDoubles($people[$b]['sorted']);
                    // "Ward Rep 1" and "Ward Rep 2" differ on purpose.
                    if ($people[$a]['sorted'] !== $people[$b]['sorted']
                        && preg_replace('/\D+/', '', $x) === preg_replace('/\D+/', '', $y)
                        && levenshtein($x, $y) <= max(1, intdiv(min(strlen($x), strlen($y)), 6))
                        && $agree($a, $b)) {
                        $link($a, $b, 'similar');
                    }
                });
            }
        }

        foreach ($buckets['short'] as $key => $shortIds) {
            $longIds = array_values(array_unique($buckets['long'][$key] ?? []));
            if ($longIds === []) {
                continue;
            }
            $pairs = [];
            foreach ($shortIds as $a) {
                foreach ($longIds as $b) {
                    if ($a !== $b && $agree($a, $b)) {
                        $pairs[] = [$a, $b];
                    }
                }
            }
            // A short, common name ("Mary Wanjiku") inside many longer ones proves nothing.
            if (count($pairs) <= self::BUCKET_LIMIT) {
                foreach ($pairs as [$a, $b]) {
                    $link($a, $b, 'subset');
                }
            }
        }

        return $this->scans->saveScan($by?->id, $checked, self::group($links), array_values(array_unique($notes)));
    }

    /**
     * The name as a list of words without titles or single-letter initials
     * (initials are kept when dropping them would leave one word).
     *
     * @return array<int, string>
     */
    public static function nameTokens(string $name): array
    {
        $words = array_values(array_filter(explode(' ', Candidate::nameKey($name)), fn ($w) => $w !== '' && ! in_array($w, self::TITLES, true)));
        $full = array_values(array_filter($words, fn ($w) => ! preg_match('/^[a-z]$/', $w)));

        return count($full) >= 2 ? $full : $words;
    }

    /** Kenyan numbers in one form (2547XXXXXXXX), whatever way they were typed. */
    public static function normalisePhone($phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';
        if (strlen($digits) === 10 && $digits[0] === '0') {
            $digits = '254'.substr($digits, 1);
        } elseif (strlen($digits) === 9 && in_array($digits[0], ['7', '1'], true)) {
            $digits = '254'.$digits;
        }

        // Too short to be a real number, or all the same digit (0000000000).
        return strlen($digits) >= 9 && count(array_unique(str_split(substr($digits, -9)))) > 2 ? $digits : null;
    }

    /**
     * Connected aspirants become one group, with every reason found inside it.
     *
     * @param  array<string, array<string, true>>  $links
     * @return array<int, array{ids: array<int, int>, reasons: array<int, string>, score: int}>
     */
    private static function group(array $links): array
    {
        $parent = [];
        $find = function (int $x) use (&$parent, &$find): int {
            $parent[$x] ??= $x;

            return $parent[$x] === $x ? $x : ($parent[$x] = $find($parent[$x]));
        };

        foreach (array_keys($links) as $pair) {
            [$a, $b] = array_map('intval', explode('-', $pair));
            $ra = $find($a);
            $rb = $find($b);
            if ($ra !== $rb) {
                $parent[max($ra, $rb)] = min($ra, $rb);
            }
        }

        $groups = [];
        foreach ($links as $pair => $types) {
            [$a, $b] = array_map('intval', explode('-', $pair));
            $root = $find($a);
            $groups[$root]['ids'][$a] = $a;
            $groups[$root]['ids'][$b] = $b;
            foreach (array_keys($types) as $type) {
                $groups[$root]['types'][$type] = true;
            }
        }

        $order = array_keys(CandidateDuplicateScanGroup::REASONS);

        return array_values(array_map(function (array $g) use ($order) {
            $reasons = array_values(array_filter($order, fn ($r) => isset($g['types'][$r])));
            $ids = array_values($g['ids']);
            sort($ids);

            return [
                'ids' => $ids,
                'reasons' => $reasons,
                'score' => array_sum(array_map(fn ($r) => self::SCORES[$r], $reasons)),
            ];
        }, $groups));
    }

    /**
     * Every shorter form of a name with two or more words, words kept A-Z.
     *
     * @param  array<int, string>  $sorted
     * @return array<int, string>
     */
    private static function shorterFormsOf(array $sorted): array
    {
        $n = count($sorted);
        $forms = [];
        // Each bit mask picks a subset of the words; skip the full name and single words.
        for ($mask = 1; $mask < (1 << $n) - 1; $mask++) {
            if (substr_count(decbin($mask), '1') < 2) {
                continue;
            }
            $words = [];
            for ($i = 0; $i < $n; $i++) {
                if ($mask & (1 << $i)) {
                    $words[] = $sorted[$i];
                }
            }
            $forms[] = implode(' ', $words);
        }

        return array_values(array_unique($forms));
    }

    /** "Ojaamong" and "Ojamong", "Mohammed" and "Mohamed": doubled letters count once. */
    private static function collapseDoubles(string $value): string
    {
        return preg_replace('/(.)\1+/', '$1', $value) ?? $value;
    }

    private static function eachPair(array $ids, callable $fn): void
    {
        $ids = array_values(array_unique($ids));
        $n = count($ids);
        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                $fn($ids[$i], $ids[$j]);
            }
        }
    }

    private static function maskEmail(string $email): string
    {
        [$user, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($user, 0, 2).'***@'.$domain;
    }
}
