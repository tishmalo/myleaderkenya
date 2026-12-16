<?php

namespace Tests\Feature;

use App\Models\Bloc;
use App\Models\Candidate;
use App\Models\County;
use App\Models\Position;
use App\Support\AspirantUrl;
use App\Support\PageTitle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Aspirant listings have readable, search-friendly paths. Old query-string
 * links move permanently to them, the most viewed aspirants lead each
 * listing, and the browser title follows the page heading.
 */
class AspirantReadableUrlTest extends TestCase
{
    use RefreshDatabase;

    private Bloc $bloc;

    private County $county;

    private Position $governor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bloc = Bloc::firstOrCreate(['name' => 'Mt. Kenya']);
        $this->county = County::create(['name' => 'Nyeri', 'bloc_id' => $this->bloc->id]);
        $this->governor = Position::firstOrCreate(['name' => 'Governor'], ['description' => 'Governor']);
    }

    private function candidate(string $name, int $views = 0): Candidate
    {
        $candidate = Candidate::create([
            'name' => $name,
            'position_id' => $this->governor->id,
            'country' => 'Kenya',
            'county' => 'Nyeri',
            'approval_status' => 'approved',
        ]);
        $candidate->forceFill(['views' => $views])->saveQuietly();

        return $candidate;
    }

    public function test_listing_urls_are_readable_paths(): void
    {
        $this->assertSame(url('/aspirants/governor'), AspirantUrl::for(['position' => $this->governor->id]));
        $this->assertSame(url('/aspirants/governor/region/mt-kenya'), AspirantUrl::for(['position' => $this->governor->id, 'bloc' => $this->bloc->id]));
        $this->assertSame(url('/aspirants/region/mt-kenya'), AspirantUrl::for(['bloc' => $this->bloc->id]));
        $this->assertSame(url('/aspirants/county/nyeri/tetu/aguthi'), AspirantUrl::for(['county' => 'Nyeri', 'constituency' => 'Tetu', 'ward' => 'Aguthi']));
        // A search has no readable form, so it keeps the query string.
        $this->assertStringContainsString('?search=', AspirantUrl::for(['search' => 'wa']));
    }

    public function test_old_query_links_redirect_permanently_and_keep_the_page(): void
    {
        $this->get('/aspirants?position='.$this->governor->id.'&bloc='.$this->bloc->id.'&page=2')
            ->assertStatus(301)
            ->assertRedirect(url('/aspirants/governor/region/mt-kenya').'?page=2');

        $this->get('/aspirants?search=wa')->assertOk();
    }

    public function test_region_pages_list_the_region_and_reject_unknown_regions(): void
    {
        $this->candidate('Wahome Thuku');

        // A region page groups its aspirants by county.
        $this->get('/aspirants/governor/region/mt-kenya')
            ->assertOk()
            ->assertSee('Nyeri')
            ->assertSee(url('/aspirants/governor/nyeri'), false);

        $this->get('/aspirants/region/nowhere')->assertNotFound();
    }

    public function test_the_most_viewed_aspirants_come_first(): void
    {
        $this->candidate('Quiet Kamau', 2);
        $this->candidate('Popular Njeri', 90);
        $this->candidate('Middling Otieno', 15);

        $this->get('/aspirants/governor/nyeri')
            ->assertOk()
            ->assertSeeInOrder(['Popular Njeri', 'Middling Otieno', 'Quiet Kamau'])
            ->assertSee('90 impressions');
    }

    public function test_the_browser_title_follows_the_page_heading(): void
    {
        $this->get(route('events.public'))
            ->assertOk()
            ->assertSee('<title>Events &amp; Forums | My Leader Kenya</title>', false);

        $this->assertSame('Privacy Policy', PageTitle::fromHtml('<h1 class="x">Privacy<br><span>Policy</span></h1>'));
        $this->assertNull(PageTitle::fromHtml('<p>No heading</p>'));
    }
}
