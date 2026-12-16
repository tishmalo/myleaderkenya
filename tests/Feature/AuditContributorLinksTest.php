<?php

namespace Tests\Feature;

use App\Contracts\Repositories\Audit\AuditRepositoryInterface;
use App\Models\Audit;
use App\Models\Bloc;
use App\Models\Candidate;
use App\Models\County;
use App\Models\Position;
use App\Models\ResourceLink;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The contributor summary on the audit trail credits each actor with the links
 * they added, alongside the candidates they created.
 */
class AuditContributorLinksTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The auditing package stays silent in the console, and PHPUnit runs in
        // the console, so switch it on for these tests.
        config(['audit.console' => true]);
    }

    private function superAdmin(): User
    {
        return User::factory()->create([
            'name' => 'Root Operator',
            'username' => 'root-operator',
            'role' => 'admin',
            'role_id' => Role::idFor(Role::SUPERADMIN),
        ]);
    }

    private function actor(string $name, string $username): User
    {
        return User::factory()->create([
            'name' => $name,
            'username' => $username,
            'role' => 'user',
            'role_id' => Role::idFor(Role::USER),
        ]);
    }

    private function county(): County
    {
        $bloc = Bloc::firstOrCreate(['name' => 'Central'], ['tribes' => []]);

        return County::create(['name' => 'Nairobi', 'bloc_id' => $bloc->id]);
    }

    private function candidate(string $name, User $creator): Candidate
    {
        $this->actingAs($creator);

        return Candidate::create([
            'name' => $name,
            'position_id' => Position::firstOrCreate(['name' => 'Governor'], ['description' => 'Governor'])->id,
            'country' => 'Kenya',
            'county' => 'Nairobi',
            'approval_status' => 'approved',
        ]);
    }

    private function link(string $title, User $creator, County $county): ResourceLink
    {
        $this->actingAs($creator);

        return ResourceLink::create([
            'user_id' => $creator->id,
            'platform' => 'facebook_group',
            'title' => $title,
            'url' => 'https://www.facebook.com/groups/'.$title,
            'county_id' => $county->id,
        ]);
    }

    private function summaryByActor(array $filters = []): array
    {
        return app(AuditRepositoryInterface::class)
            ->candidateCreatorSummary($filters)
            ->mapWithKeys(fn ($row) => [$row->actor_name => (int) $row->links_added])
            ->all();
    }

    public function test_links_outside_the_selected_date_range_are_left_out(): void
    {
        $alice = $this->actor('Alice Actor', 'alice-actor');
        $county = $this->county();

        $this->candidate('Alice aspirant', $alice);

        $older = $this->link('alice-old', $alice, $county);
        $this->link('alice-fresh', $alice, $county);

        // Push only the older link outside today's window.
        Audit::query()
            ->where('auditable_type', (new ResourceLink())->getMorphClass())
            ->where('auditable_id', $older->id)
            ->update(['created_at' => now()->subDays(10)]);

        $this->assertSame(['Alice Actor' => 2], $this->summaryByActor());

        $today = now()->toDateString();

        $this->assertSame(
            ['Alice Actor' => 1],
            $this->summaryByActor(['date_from' => $today, 'date_to' => $today])
        );
    }

    public function test_links_added_counts_the_links_each_actor_created(): void
    {
        $alice = $this->actor('Alice Actor', 'alice-actor');
        $bob = $this->actor('Bob Actor', 'bob-actor');
        $county = $this->county();

        $this->candidate('Alice aspirant', $alice);
        $this->candidate('Bob aspirant', $bob);

        $this->link('alice-one', $alice, $county);
        $this->link('alice-two', $alice, $county);
        $this->link('alice-three', $alice, $county);
        $this->link('bob-one', $bob, $county);

        $this->assertSame([
            'Alice Actor' => 3,
            'Bob Actor' => 1,
        ], $this->summaryByActor());
    }

    public function test_a_link_deleted_afterwards_still_credits_its_creator(): void
    {
        $alice = $this->actor('Alice Actor', 'alice-actor');
        $county = $this->county();

        $this->candidate('Alice aspirant', $alice);

        $kept = $this->link('alice-kept', $alice, $county);
        $removed = $this->link('alice-removed', $alice, $county);

        $this->actingAs($alice);
        $removed->delete();

        $this->assertNull(ResourceLink::query()->find($removed->id));
        $this->assertSame(['Alice Actor' => 2], $this->summaryByActor());
    }

    public function test_the_page_shows_a_links_added_column_per_actor(): void
    {
        $admin = $this->superAdmin();
        $alice = $this->actor('Alice Actor', 'alice-actor');
        $bob = $this->actor('Bob Actor', 'bob-actor');
        $county = $this->county();

        $this->candidate('Alice aspirant', $alice);
        $this->candidate('Bob aspirant', $bob);

        foreach (range(1, 7) as $index) {
            $this->link('alice-'.$index, $alice, $county);
        }

        $this->link('bob-one', $bob, $county);

        $response = $this->actingAs($admin)->get(route('audits.index'))->assertOk();

        $response->assertSee('Links added');

        $table = $this->contributorTable((string) $response->getContent());

        $aliceRow = $this->rowFor($table, 'Alice Actor');
        $bobRow = $this->rowFor($table, 'Bob Actor');

        $this->assertStringContainsString('>7<', $aliceRow);
        $this->assertStringContainsString('>1<', $bobRow);
    }

    public function test_the_contributor_card_filters_by_date_range_and_shows_cumulative_totals(): void
    {
        $admin = $this->superAdmin();
        $alice = $this->actor('Alice Actor', 'alice-actor');
        $bob = $this->actor('Bob Actor', 'bob-actor');
        $county = $this->county();

        $this->candidate('Alice aspirant', $alice);
        $this->candidate('Bob aspirant', $bob);
        $this->link('alice-one', $alice, $county);
        $this->link('bob-one', $bob, $county);

        // Bob's activity happened ten days ago, outside the range below.
        Audit::query()->where('user_id', $bob->id)->update(['created_at' => now()->subDays(10)]);

        $today = now()->toDateString();

        $response = $this->actingAs($admin)->get(route('audits.index', [
            'contributor_from' => $today,
            'contributor_to' => $today,
        ]))->assertOk();

        $table = $this->contributorTable((string) $response->getContent());

        $this->assertStringContainsString('Alice Actor', $table);
        $this->assertStringNotContainsString('Bob Actor', $table);
        $this->assertStringContainsString('Cumulative total', $table);
        $this->assertStringContainsString('1 contributor', $table);

        $named = $this->actingAs($admin)->get(route('audits.index', ['contributor_actor' => 'Bob']))->assertOk();
        $namedTable = $this->contributorTable((string) $named->getContent());

        $this->assertStringContainsString('Bob Actor', $namedTable);
        $this->assertStringNotContainsString('Alice Actor', $namedTable);
    }

    public function test_the_contributor_card_exports_each_contributor_with_the_aspirants_they_added(): void
    {
        $admin = $this->superAdmin();
        $alice = $this->actor('Alice Actor', 'alice-actor');
        $bob = $this->actor('Bob Actor', 'bob-actor');

        $this->actingAs($alice);
        $mca = Position::firstOrCreate(['name' => 'MCA'], ['description' => 'MCA']);
        Candidate::create([
            'name' => 'Zawadi Ward Rep', 'position_id' => $mca->id, 'country' => 'Kenya',
            'county' => 'Nairobi', 'constituency' => 'Westlands', 'ward' => 'Parklands/Highridge',
            'phone' => '0712345678', 'phone_1' => '0712345678', 'email_1' => 'zawadi@example.com',
            'approval_status' => 'approved',
        ]);
        $governor = $this->candidate('Amani Governor', $alice);
        $governor->forceFill(['constituency' => 'Ignored', 'ward' => 'Ignored'])->saveQuietly();
        $gone = $this->candidate('Deleted Aspirant', $alice);
        $this->candidate('Bob aspirant', $bob);
        $gone->delete();

        $page = $this->actingAs($admin)->get(route('audits.index', ['contributor_actor' => 'Alice']))->assertOk();
        $page->assertSee('formaction="'.route('audits.contributors.export').'"', false);
        $page->assertSee(route('audits.contributors.export', ['contributor_id' => $alice->id]), false);

        $response = $this->actingAs($admin)
            ->get(route('audits.contributors.export', ['contributor_actor' => 'Alice']))
            ->assertOk();
        $this->assertStringContainsString('aspirant_contributors_alice_actor.xlsx', (string) $response->headers->get('content-disposition'));

        $rows = iterator_to_array(\App\Support\Spreadsheet\SpreadsheetReader::open($response->getFile()->getPathname())->rows());
        $this->assertSame(['Contributor', 'Aspirant', 'Has contacts', 'Phone numbers', 'Emails', 'Position', 'Jurisdiction'], $rows[1]);
        $this->assertCount(3, $rows, 'Alice\'s two live aspirants; deleted ones and Bob\'s are left out');

        // Sorted by aspirant name within the contributor.
        $this->assertSame(['Alice Actor', 'Amani Governor', 'No', '', '', 'Governor', 'Nairobi County'], array_replace(array_fill(0, 7, ''), $rows[2]));
        $this->assertSame(
            ['Alice Actor', 'Zawadi Ward Rep', 'Yes', '0712345678', 'zawadi@example.com', 'MCA', 'Parklands/Highridge Ward, Westlands Constituency, Nairobi County'],
            array_replace(array_fill(0, 7, ''), $rows[3])
        );

        $zip = new \ZipArchive;
        $zip->open($response->getFile()->getPathname());
        $this->assertStringContainsString('name="Contributors"', $zip->getFromName('xl/workbook.xml'));
        $zip->close();

        // Two contributors whose names both match "Ali": the row's Download picks exactly one.
        $alison = $this->actor('Alison Other', 'alison-other');
        $this->candidate('Alison aspirant', $alison);
        $both = $this->actingAs($admin)->get(route('audits.contributors.export', ['contributor_actor' => 'Ali']))->assertOk();
        $this->assertCount(4, iterator_to_array(\App\Support\Spreadsheet\SpreadsheetReader::open($both->getFile()->getPathname())->rows()));

        $one = $this->actingAs($admin)->get(route('audits.contributors.export', ['contributor_id' => $alison->id]))->assertOk();
        $this->assertStringContainsString('aspirant_contributors_alison_other.xlsx', (string) $one->headers->get('content-disposition'));
        $oneRows = iterator_to_array(\App\Support\Spreadsheet\SpreadsheetReader::open($one->getFile()->getPathname())->rows());
        $this->assertCount(2, $oneRows);
        $this->assertSame(['Alison Other', 'Alison aspirant'], array_slice($oneRows[2], 0, 2));

        // Regular users cannot download it.
        $this->actingAs($bob)->get(route('audits.contributors.export'))->assertStatus(302);
    }

    private function contributorTable(string $html): string
    {
        $start = strpos($html, 'candidate-contributors-title');

        $this->assertNotFalse($start, 'The contributor summary is missing from the audit page.');

        return substr($html, (int) $start);
    }

    private function rowFor(string $table, string $actorName): string
    {
        foreach (explode('<tr', $table) as $row) {
            if (str_contains($row, $actorName)) {
                return $row;
            }
        }

        $this->fail("No contributor row found for {$actorName}.");
    }
}
