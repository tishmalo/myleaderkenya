<?php

namespace Tests\Feature;

use App\Models\Bloc;
use App\Models\County;
use App\Models\ResourceLink;
use App\Models\User;
use App\Services\Admin\LinkExportService;
use App\Support\Spreadsheet\SpreadsheetReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResourceLinkFilterExportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $jane;

    private User $otieno;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'superadmin', 'name' => 'Site Admin']);
        $this->jane = User::factory()->create(['name' => 'Jane Citizen']);
        $this->otieno = User::factory()->create(['name' => 'Otieno Voter']);

        $bloc = Bloc::firstOrCreate(['name' => 'Central'], ['tribes' => []]);
        $county = County::create(['name' => 'Nyandarua', 'bloc_id' => $bloc->id]);

        $this->link($this->jane, $county, 'Jane Approved Group', 'approved', '2026-01-10 09:00:00');
        $this->link($this->jane, $county, 'Jane Pending Page', 'pending', '2026-02-15 23:30:00');
        $this->link($this->otieno, $county, 'Otieno Rejected Page', 'rejected', '2026-02-20 08:00:00');
        $this->link($this->otieno, $county, '=HYPERLINK("http://evil.test")', 'approved', '2026-03-05 12:00:00');
    }

    private function link(User $user, County $county, string $title, string $status, string $at): ResourceLink
    {
        $link = ResourceLink::create([
            'user_id' => $user->id,
            'platform' => 'facebook_group',
            'title' => $title,
            'url' => 'https://www.facebook.com/groups/'.md5($title),
            'county_id' => $county->id,
            'approval_status' => $status,
        ]);
        $link->forceFill(['created_at' => $at])->save();

        return $link;
    }

    /** @return array<int, array<int, string>> rows keyed from 1, cells padded */
    private function sheet($response, int $width): array
    {
        $rows = iterator_to_array(SpreadsheetReader::open($response->getFile()->getPathname())->rows());

        return array_map(fn (array $row) => array_replace(array_fill(0, $width, ''), $row), $rows);
    }

    public function test_the_list_offers_submitters_and_filters_by_them(): void
    {
        $this->actingAs($this->admin)
            ->get(route('links.index'))
            ->assertOk()
            ->assertSee('Jane Citizen (2)')
            ->assertSee('Otieno Voter (2)')
            ->assertSee('Download 4 links (Excel)');

        $this->actingAs($this->admin)
            ->get(route('links.index', ['submitted_by' => $this->jane->id]))
            ->assertOk()
            ->assertSee('Jane Approved Group')
            ->assertSee('Jane Pending Page')
            ->assertDontSee('Otieno Rejected Page');
    }

    public function test_the_list_filters_by_part_of_the_submitter_name(): void
    {
        $this->actingAs($this->admin)
            ->get(route('links.index', ['submitter_name' => 'otie']))
            ->assertOk()
            ->assertSee('value="otie"', false)
            ->assertSee('Otieno Rejected Page')
            ->assertDontSee('Jane Approved Group')
            ->assertDontSee('Jane Pending Page');

        $this->actingAs($this->admin)
            ->get(route('links.index', ['submitter_name' => '%']))
            ->assertOk()
            ->assertSee('No links match these filters.');
    }

    public function test_not_approved_shows_pending_and_rejected_links(): void
    {
        $this->actingAs($this->admin)
            ->get(route('links.index', ['status' => 'not_approved']))
            ->assertOk()
            ->assertSee('Jane Pending Page')
            ->assertSee('Otieno Rejected Page')
            ->assertDontSee('Jane Approved Group');

        $this->actingAs($this->admin)
            ->get(route('links.index', ['status' => 'approved', 'submitted_by' => $this->jane->id]))
            ->assertOk()
            ->assertSee('Jane Approved Group')
            ->assertDontSee('Jane Pending Page')
            ->assertDontSee('Otieno Rejected Page');
    }

    public function test_unknown_filter_values_are_ignored(): void
    {
        $this->actingAs($this->admin)
            ->get(route('links.index', ['status' => 'bogus', 'submitted_by' => 'abc']))
            ->assertOk()
            ->assertSee('Download 4 links (Excel)');
    }

    public function test_the_list_filters_by_submission_period_and_counts_each_submitter(): void
    {
        $page = $this->actingAs($this->admin)
            ->get(route('links.index', ['date_from' => '2026-02-01', 'date_to' => '2026-02-28']))
            ->assertOk()
            ->assertSee('Feb 1, 2026 to Feb 28, 2026')
            ->assertSee('Jane Pending Page')
            ->assertSee('Otieno Rejected Page')
            ->assertDontSee('Jane Approved Group')
            ->assertDontSee('HYPERLINK');

        $page->assertSeeInOrder(['Links by submitter', '2 submitters', '2 links']);

        // The end date counts the whole day; a reversed range is swapped.
        $this->actingAs($this->admin)
            ->get(route('links.index', ['date_from' => '2026-02-15', 'date_to' => '2026-01-10']))
            ->assertOk()
            ->assertSee('Jane Approved Group')
            ->assertSee('Jane Pending Page')
            ->assertDontSee('Otieno Rejected Page');

        $this->actingAs($this->admin)
            ->get(route('links.index', ['date_from' => '2026-02-30']))
            ->assertOk()
            ->assertSee('All time');
    }

    public function test_the_submitter_download_counts_links_per_person(): void
    {
        $response = $this->actingAs($this->admin)->get(route('links.export-submitters'))->assertOk();

        $this->assertStringContainsString('spreadsheetml', $response->headers->get('Content-Type'));
        $this->assertMatchesRegularExpression('/links_by_submitter_.*\.xlsx/', $response->headers->get('Content-Disposition'));

        $rows = $this->sheet($response, 7);
        $this->assertSame(LinkExportService::SUBMITTER_COLUMNS, $rows[1]);
        $this->assertCount(4, $rows, 'header, two submitters and a total');
        // Equal counts are ordered by name.
        $this->assertSame(['Jane Citizen', '2', '1', '1', '0'], array_slice($rows[2], 0, 5));
        $this->assertSame('2026-01-10 09:00', $rows[2][5]);
        $this->assertSame('2026-02-15 23:30', $rows[2][6]);
        $this->assertSame(['Otieno Voter', '2', '1', '0', '1'], array_slice($rows[3], 0, 5));
        $this->assertSame(['Total (2 submitters)', '4', '2', '1', '1'], array_slice($rows[4], 0, 5));
    }

    public function test_the_submitter_download_follows_the_period_and_filters(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('links.export-submitters', ['date_from' => '2026-02-16', 'date_to' => '2026-03-31']))
            ->assertOk();
        $this->assertStringContainsString('links_by_submitter_from_2026-02-16_to_2026-03-31_', $response->headers->get('Content-Disposition'));

        $rows = $this->sheet($response, 7);
        $this->assertCount(3, $rows);
        $this->assertSame(['Otieno Voter', '2', '1', '0', '1'], array_slice($rows[2], 0, 5));

        $rows = $this->sheet($this->actingAs($this->admin)
            ->get(route('links.export-submitters', ['status' => 'approved'])), 7);
        $this->assertSame(['Jane Citizen', '1', '1', '0', '0'], array_slice($rows[2], 0, 5));
        $this->assertSame(['Otieno Voter', '1', '1', '0', '0'], array_slice($rows[3], 0, 5));
        $this->assertSame(['Total (2 submitters)', '2', '2', '0', '0'], array_slice($rows[4], 0, 5));
    }

    public function test_the_links_download_is_excel_and_follows_the_filters(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('links.export', ['status' => 'not_approved', 'submitted_by' => $this->otieno->id]))
            ->assertOk();

        $this->assertMatchesRegularExpression('/pages_and_links_.*\.xlsx/', $response->headers->get('Content-Disposition'));

        $rows = $this->sheet($response, 16);
        $this->assertSame(LinkExportService::LINK_COLUMNS, $rows[1]);
        $this->assertCount(2, $rows);
        $this->assertSame('Otieno Rejected Page', $rows[2][0]);
        $this->assertSame('Otieno Voter', $rows[2][11]);
        $this->assertSame('Rejected', $rows[2][13]);
    }

    public function test_the_links_download_keeps_formulas_as_plain_text(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('links.export', ['status' => 'approved', 'submitted_by' => $this->otieno->id]));

        $rows = $this->sheet($response, 16);
        $this->assertSame('=HYPERLINK("http://evil.test")', $rows[2][0]);

        $zip = new \ZipArchive;
        $zip->open($response->getFile()->getPathname());
        $this->assertStringNotContainsString('<f>', (string) $zip->getFromName('xl/worksheets/sheet1.xml'));
    }

    public function test_the_downloads_need_the_admin_permission(): void
    {
        foreach (['links.export', 'links.export-submitters'] as $route) {
            $this->get(route($route))->assertRedirect();

            $this->actingAs($this->jane)
                ->get(route($route))
                ->assertRedirect();
        }
    }
}
