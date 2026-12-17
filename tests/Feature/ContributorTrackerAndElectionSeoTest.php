<?php

namespace Tests\Feature;

use App\Models\AspirantContribution;
use App\Models\AspirantFundingAccount;
use App\Models\AspirantWithdrawal;
use App\Models\Bloc;
use App\Models\Candidate;
use App\Models\County;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * My Contributions follows every aspirant a user paid into; the account
 * overview points users at aspirant dashboards; and the aspirant and county
 * pages carry search-friendly headings and titles.
 */
class ContributorTrackerAndElectionSeoTest extends TestCase
{
    use RefreshDatabase;

    private function member(string $email = 'jane@example.com'): User
    {
        return User::factory()->create([
            'email' => $email, 'gender' => 'female', 'year_of_birth' => 1990, 'county' => 'Nairobi',
            'constituency' => 'Westlands', 'ward' => 'Parklands', 'country_of_residence' => 'Kenya',
        ]);
    }

    private function candidate(string $name, string $position = 'Governor', array $overrides = []): Candidate
    {
        return Candidate::create(array_merge([
            'name' => $name,
            'position_id' => Position::firstOrCreate(['name' => $position], ['description' => $position])->id,
            'country' => 'Kenya',
            'county' => 'Nairobi',
            'approval_status' => 'approved',
        ], $overrides));
    }

    private function paid(Candidate $candidate, ?User $user, float $amount, string $name, string $status = 'paid'): AspirantContribution
    {
        return AspirantContribution::create([
            'candidate_id' => $candidate->id,
            'user_id' => $user?->id,
            'reference' => 'MLK'.Str::upper(Str::random(10)),
            'tracking_token' => Str::random(48),
            'contributor_name' => $name,
            'contributor_phone' => '254712345678',
            'channel' => 'mpesa',
            'amount' => $amount,
            'net_amount' => $amount,
            'status' => $status,
            'paid_at' => $status === 'paid' ? now()->subDay() : null,
        ]);
    }

    public function test_a_contributor_follows_all_money_in_and_out_of_the_aspirants_they_support(): void
    {
        $jane = $this->member();
        $amina = $this->candidate('Amina Wekesa');
        $other = $this->candidate('Brian Otieno');
        AspirantFundingAccount::create(['candidate_id' => $amina->id, 'status' => 'active', 'activated_at' => now()]);

        $this->paid($amina, $jane, 1000, 'Jane Member');
        $this->paid($amina, null, 2500, 'Peter Kamau');
        $this->paid($other, $jane, 300, 'Jane Member', 'pending');
        AspirantWithdrawal::create([
            'candidate_id' => $amina->id, 'amount' => 1200, 'usage_category' => 'transport',
            'usage_description' => 'Fuel for the ward tour vehicles.', 'payout_method' => 'mpesa',
            'payout_account' => '0712345678', 'status' => 'paid', 'paid_at' => now(),
        ]);

        $this->actingAs($jane)->get(route('account.contributions.index'))->assertOk()
            ->assertSee('data-contributed-aspirant="'.$amina->id.'"', false)
            // A pending payment is listed in the history but does not attach the aspirant yet.
            ->assertDontSee('data-contributed-aspirant="'.$other->id.'"', false)
            ->assertSee('KES 3,500.00')
            ->assertSee(route('account.contributions.show', $amina), false);

        $this->actingAs($jane)->get(route('account.contributions.show', $amina))->assertOk()
            ->assertSee('Peter Kamau')
            ->assertSee('Fuel for the ward tour vehicles.')
            ->assertSee('KES 1,200.00')
            ->assertSee('KES 1,000.00');

        $this->actingAs($jane)->get(route('account.contributions.show', $other))->assertNotFound();
        $this->actingAs($this->member('someone@example.com'))->get(route('account.contributions.show', $amina))->assertNotFound();
    }

    public function test_my_contributions_is_second_in_the_account_menu_and_the_overview_offers_aspirant_dashboards(): void
    {
        $this->assertSame('account.contributions.index', config('my-account-sidebar.items.1.route'));
        $this->assertSame('aspirant.support.index', config('aspirant-sidebar.items.1.route'));

        $this->actingAs($this->member())->get(route('my-account'))->assertOk()
            ->assertSee('Do you manage an aspirant?')
            ->assertSee('Get aspirant dashboards by claiming or adding an aspirant.')
            ->assertSee('data-quick-links', false)
            ->assertSee(route('aspirants.register'), false)
            ->assertSee(route('aspirants.public'), false);
    }

    public function test_county_pages_lead_with_the_2027_general_elections_heading_and_title(): void
    {
        $bloc = Bloc::firstOrCreate(['name' => 'Coast'], ['tribes' => []]);
        $kwale = County::create(['name' => 'Kwale', 'bloc_id' => $bloc->id]);

        $this->get(route('counties.public'))->assertOk()
            ->assertSee('<title>Kenya Counties for 2027 General Elections | My Leader Kenya</title>', false)
            ->assertSee('Kenya Counties for 2027 General Elections</h1>', false);

        $this->get(route('county.show', $kwale))->assertOk()
            ->assertSee('<title>Kwale County 2027 General Elections Aspirants | My Leader Kenya</title>', false)
            ->assertSee('Kwale County <span class="county-hero-name-rest">2027 General Elections Aspirants</span></h1>', false);
    }

    public function test_an_aspirant_profile_is_titled_for_a_search_by_name_and_seat(): void
    {
        $president = $this->candidate('Edwin Sifuna', 'President', ['county' => null, 'nick_name' => 'Sifuna']);
        $governor = $this->candidate('Jane Doe');

        $this->get(route('aspirants.show', $president))->assertOk()
            ->assertSee('<title>Edwin Sifuna Presidential Candidate 2027 General Elections | My Leader Kenya</title>', false)
            ->assertSee('Edwin Sifuna (Sifuna) is a Presidential candidate in the Kenya 2027 General Elections', false)
            ->assertSee('Edwin Sifuna presidential candidate 2027 general elections', false)
            ->assertSee('"@type": "ProfilePage"', false)
            ->assertSee('"@type": "BreadcrumbList"', false)
            ->assertSee('Presidential candidate · Kenya 2027 General Elections');

        $this->get(route('aspirants.show', $governor))->assertOk()
            ->assertSee('<title>Jane Doe Governor Candidate, Nairobi County – 2027 General Elections | My Leader Kenya</title>', false);
    }
}
