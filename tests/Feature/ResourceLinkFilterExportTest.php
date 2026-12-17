<?php

namespace Tests\Feature;

use App\Models\Bloc;
use App\Models\County;
use App\Models\ResourceLink;
use App\Models\User;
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

        $this->link($this->jane, $county, 'Jane Approved Group', 'approved');
        $this->link($this->jane, $county, 'Jane Pending Page', 'pending');
        $this->link($this->otieno, $county, 'Otieno Rejected Page', 'rejected');
        $this->link($this->otieno, $county, '=HYPERLINK("http://evil.test")', 'approved');
    }

    private function link(User $user, County $county, string $title, string $status): ResourceLink
    {
        return ResourceLink::create([
            'user_id' => $user->id,
            'platform' => 'facebook_group',
            'title' => $title,
            'url' => 'https://www.facebook.com/groups/'.md5($title),
            'county_id' => $county->id,
            'approval_status' => $status,
        ]);
    }

    public function test_the_list_offers_submitters_and_filters_by_them(): void
    {
        $this->actingAs($this->admin)
            ->get(route('links.index'))
            ->assertOk()
            ->assertSee('Jane Citizen (2)')
            ->assertSee('Otieno Voter (2)')
            ->assertSee('Download 4 links (CSV)');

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
            ->get(route('links.index', ['submitter_name' => 'nobody here']))
            ->assertOk()
            ->assertSee('No links match these filters.');

        $this->actingAs($this->admin)
            ->get(route('links.index', ['submitter_name' => '%']))
            ->assertOk()
            ->assertSee('No links match these filters.');

        $csv = $this->actingAs($this->admin)
            ->get(route('links.export', ['submitter_name' => 'JANE', 'status' => 'pending']))
            ->streamedContent();

        $this->assertStringContainsString('Jane Pending Page', $csv);
        $this->assertStringNotContainsString('Jane Approved Group', $csv);
        $this->assertStringNotContainsString('Otieno', $csv);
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
            ->assertSee('Download 4 links (CSV)');
    }

    public function test_the_download_follows_the_filters(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('links.export', ['status' => 'not_approved', 'submitted_by' => $this->otieno->id]));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment; filename=pages-and-links-', $response->headers->get('Content-Disposition'));

        $csv = $response->streamedContent();
        $lines = array_values(array_filter(explode("\n", trim($csv))));

        $this->assertCount(2, $lines);
        $this->assertStringContainsString('Submitted by', $lines[0]);
        $this->assertStringContainsString('Otieno Rejected Page', $lines[1]);
        $this->assertStringContainsString('Otieno Voter', $lines[1]);
        $this->assertStringContainsString('Rejected', $lines[1]);
    }

    public function test_the_download_neutralises_formulas(): void
    {
        $csv = $this->actingAs($this->admin)
            ->get(route('links.export', ['status' => 'approved', 'submitted_by' => $this->otieno->id]))
            ->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString(',=HYPERLINK', $csv);
        $this->assertStringNotContainsString('"=HYPERLINK', $csv);
    }

    public function test_the_download_needs_the_admin_permission(): void
    {
        $this->get(route('links.export'))->assertRedirect();

        $this->actingAs($this->jane)
            ->get(route('links.export'))
            ->assertRedirect();
    }
}
