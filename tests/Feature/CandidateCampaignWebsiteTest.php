<?php

namespace Tests\Feature;

use App\Models\CampaignWebsiteRequest;
use App\Models\Candidate;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CandidateCampaignWebsiteTest extends TestCase
{
    use RefreshDatabase;

    private function member(): User
    {
        return User::factory()->create([
            'gender' => 'female', 'year_of_birth' => 1990, 'county' => 'Nairobi',
            'constituency' => 'Westlands', 'ward' => 'Parklands', 'country_of_residence' => 'Kenya',
        ]);
    }

    private function candidate(array $overrides = []): Candidate
    {
        return Candidate::create(array_merge([
            'name' => 'Jane Doe',
            'position_id' => Position::firstOrCreate(['name' => 'Governor'], ['description' => 'Governor'])->id,
            'country' => 'Kenya',
            'county' => 'Nairobi',
            'approval_status' => 'approved',
        ], $overrides));
    }

    public function test_a_profile_with_a_website_shows_it_in_the_floating_viewer_and_a_new_tab(): void
    {
        $candidate = $this->candidate(['website_url' => 'https://www.janedoe.co.ke/']);

        $this->get(route('aspirants.show', $candidate))->assertOk()
            ->assertSee('data-campaign-website', false)
            ->assertSee('janedoe.co.ke')
            ->assertSee('data-sc-open="'.$candidate->id.'"', false)
            ->assertSee('data-sc-viewer', false)
            ->assertSee('href="https://www.janedoe.co.ke/" target="_blank"', false)
            // One website: no strip of other websites.
            ->assertDontSee('title="Other websites"', false)
            ->assertDontSee('data-website-add', false);
    }

    public function test_the_public_profile_has_no_website_section_or_offer_without_a_website(): void
    {
        $owner = $this->member();
        $candidate = $this->candidate(['user_id' => $owner->id]);

        // Not for visitors, and not for the aspirant either: they manage it on the dashboard.
        foreach ([null, $owner] as $viewer) {
            ($viewer ? $this->actingAs($viewer) : $this)->get(route('aspirants.show', $candidate))->assertOk()
                ->assertDontSee('data-campaign-website', false)
                ->assertDontSee('Get a campaign website')
                ->assertDontSee('data-sc-viewer', false);
        }
    }

    public function test_the_aspirant_gets_a_website_offer_and_manages_the_link_on_the_dashboard(): void
    {
        $owner = $this->member();
        $owner->forceFill(['is_aspirant' => true, 'is_voter' => false])->save();
        $candidate = $this->candidate(['user_id' => $owner->id]);

        $this->actingAs($owner)->get(route('aspirant.dashboard'))->assertOk()
            ->assertSee('data-website-cta', false)
            ->assertSee('data-campaign-website-manage', false)
            ->assertSee('Get a campaign website')
            ->assertSee(route('campaign-tools.show', 'campaign-websites-web-design'), false)
            ->assertSee(route('aspirants.website.update', $candidate), false);

        $this->actingAs($owner)->patch(route('aspirants.website.update', $candidate), ['website_url' => 'janedoe'])
            ->assertSessionHasErrors('website_url');

        $this->actingAs($owner)->patch(route('aspirants.website.update', $candidate), ['website_url' => 'https://janedoe.co.ke'])
            ->assertRedirect(route('aspirant.dashboard').'#profile');
        $this->assertSame('https://janedoe.co.ke', $candidate->refresh()->website_url);

        // With a website: no offer, the link to change or remove, and it shows on the profile.
        $this->actingAs($owner)->get(route('aspirant.dashboard'))->assertOk()
            ->assertDontSee('data-website-cta', false)
            ->assertSee('janedoe.co.ke')
            ->assertSee('Remove');
        $this->get(route('aspirants.show', $candidate))->assertSee('data-campaign-website', false);

        // Saving social links leaves the website alone.
        $this->actingAs($owner)->patch(route('aspirant.social-links.update'), ['facebook_url' => 'https://facebook.com/jane']);
        $this->assertSame('https://janedoe.co.ke', $candidate->refresh()->website_url);

        $this->actingAs($owner)->patch(route('aspirants.website.update', $candidate), ['website_url' => '']);
        $this->assertNull($candidate->refresh()->website_url);
    }

    public function test_only_people_who_manage_the_aspirant_can_set_the_website(): void
    {
        $candidate = $this->candidate();

        $this->actingAs($this->member())->patch(route('aspirants.website.update', $candidate), ['website_url' => 'https://evil.example'])
            ->assertForbidden();
        $this->assertNull($candidate->refresh()->website_url);

        $manager = $this->member();
        $manager->relatedCandidates()->attach($candidate->id, ['relationship' => 'campaign_manager', 'dashboard_access_enabled' => true]);
        $this->actingAs($manager)->patch(route('aspirants.website.update', $candidate), ['website_url' => 'https://janedoe.co.ke'])
            ->assertRedirect();
        $this->assertSame('https://janedoe.co.ke', $candidate->refresh()->website_url);
    }

    public function test_a_website_the_team_built_goes_live_on_the_profile_from_the_request(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'role_id' => Role::idFor(Role::SUPERADMIN)]);
        $candidate = $this->candidate();
        $request = CampaignWebsiteRequest::create(['candidate_id' => $candidate->id, 'candidate_name' => 'Jane Doe', 'status' => 'in_progress']);

        $this->actingAs($admin)->patch(route('campaign-website-requests.update', $request), [
            'status' => 'completed', 'live_url' => 'https://janedoe.co.ke',
        ])->assertSessionHas('success', "Website request updated. The live website now shows on Jane Doe's profile.");

        $this->assertSame('https://janedoe.co.ke', $candidate->refresh()->website_url);
        $this->assertSame('https://janedoe.co.ke', $request->refresh()->live_url);
    }

    public function test_the_admin_form_saves_the_website(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'role_id' => Role::idFor(Role::SUPERADMIN)]);
        $candidate = $this->candidate();

        $this->actingAs($admin)->get(route('candidates.edit', $candidate))->assertOk()->assertSee('name="website_url"', false);
    }
}
