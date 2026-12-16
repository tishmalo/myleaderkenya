<?php

namespace App\Services\Audit;

use App\Contracts\Repositories\Audit\AuditRepositoryInterface;
use App\Services\Admin\CandidateService;
use App\Support\Spreadsheet\XlsxWriter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The Excel download behind the audit page's "Aspirant contributors" card:
 * each contributor with the aspirants they added that are still on the site.
 */
class ContributorExportService
{
    public const COLUMNS = ['Contributor', 'Aspirant', 'Has contacts', 'Phone numbers', 'Emails', 'Position', 'Jurisdiction'];

    public function __construct(private AuditRepositoryInterface $audits) {}

    /**
     * @param  array{actor?:string, user_id?:int|string, date_from?:string, date_to?:string}  $filters
     */
    public function download(array $filters = []): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'contrib');
        $writer = new XlsxWriter($path, 'Aspirants by contributor');
        $writer->setColumns(array_map(fn (string $header) => [
            'header' => $header,
            'width' => match ($header) {
                'Contributor', 'Aspirant', 'Emails' => 30,
                'Phone numbers' => 26,
                'Jurisdiction' => 48,
                'Has contacts' => 14,
                default => 24,
            },
            'text' => $header === 'Phone numbers',
        ], self::COLUMNS));

        $totals = [];
        foreach ($this->audits->candidatesByCreator($filters) as $row) {
            $contributor = $row->actor_name ?: 'User #'.$row->user_id;
            $phones = self::distinct([$row->phone, $row->phone_1, $row->phone_2]);
            $emails = self::distinct([$row->email, $row->email_1, $row->email_2]);

            $writer->addRow([
                $contributor,
                (string) $row->candidate_name,
                $phones !== [] || $emails !== [] ? 'Yes' : 'No',
                implode(', ', $phones),
                implode(', ', $emails),
                (string) ($row->position_name ?? ''),
                self::jurisdiction($row),
            ]);

            $key = (int) $row->user_id;
            $totals[$key] ??= [$contributor, 0, 0];
            $totals[$key][1]++;
            if ($phones !== [] || $emails !== []) {
                $totals[$key][2]++;
            }
        }

        $writer->addInfoSheet('Contributors', [34, 18, 22], array_merge(
            [['Contributor', 'Aspirants added', 'With contacts']],
            array_map(fn (array $t) => [$t[0], (string) $t[1], (string) $t[2]], array_values($totals)),
        ));
        $writer->close();

        // One contributor's file is named after them.
        $only = count($totals) === 1 && (! empty($filters['user_id']) || ! empty($filters['actor']))
            ? Str::slug(reset($totals)[0], '_') : '';
        $name = 'aspirant_contributors'
            .($only !== '' ? '_'.$only : '')
            .(! empty($filters['date_from']) ? '_from_'.$filters['date_from'] : '')
            .(! empty($filters['date_to']) ? '_to_'.$filters['date_to'] : '')
            .'.xlsx';

        return response()->download($path, $name, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    /**
     * Where the aspirant is running: the ward, constituency and county the
     * position needs, or every place on record when the position is not one
     * the site knows the level of. Blank places are left out.
     */
    public static function jurisdiction(object $row): string
    {
        $needs = CandidateService::importLocationNeeds((string) ($row->position_name ?? ''));
        $known = $needs['county'] || $needs['constituency'] || $needs['ward'];

        $parts = [];
        if ((! $known || $needs['ward']) && filled($row->ward)) {
            $parts[] = self::suffix((string) $row->ward, 'Ward');
        }
        if ((! $known || $needs['constituency']) && filled($row->constituency)) {
            $parts[] = self::suffix((string) $row->constituency, 'Constituency');
        }
        if ((! $known || $needs['county']) && filled($row->county)) {
            $parts[] = self::suffix((string) $row->county, 'County');
        }

        return $parts !== [] ? implode(', ', $parts) : (filled($row->country) ? (string) $row->country : '');
    }

    private static function suffix(string $place, string $level): string
    {
        $place = trim($place);

        return str_ends_with(mb_strtolower($place), mb_strtolower($level)) ? $place : $place.' '.$level;
    }

    /** @return array<int, string> */
    private static function distinct(array $values): array
    {
        $seen = [];
        foreach ($values as $value) {
            $value = trim((string) $value);
            if ($value !== '' && ! isset($seen[mb_strtolower($value)])) {
                $seen[mb_strtolower($value)] = $value;
            }
        }

        return array_values($seen);
    }
}
