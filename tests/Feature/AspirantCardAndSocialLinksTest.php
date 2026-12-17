<?php

namespace Tests\Feature;

use App\Models\Bloc;
use App\Models\Candidate;
use App\Models\County;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AspirantCardAndSocialLinksTest extends TestCase
{
    use RefreshDatabase;

    private function candidate(array $attributes = []): Candidate
    {
        return Candidate::create(array_merge([
            'name' => 'Amina Wekesa',
            'slug' => 'amina-wekesa',
            'position_id' => Position::firstOrCreate(['name' => 'Governor'], ['description' => 'Governor'])->id,
            'country' => 'Kenya',
            'approval_status' => 'approved',
        ], $attributes));
    }

    public function test_the_whole_aspirant_card_links_to_the_profile(): void
    {
        County::create(['name' => 'Nyeri', 'bloc_id' => Bloc::firstOrCreate(['name' => 'Mt. Kenya'])->id]);
        $candidate = $this->candidate(['county' => 'Nyeri']);

        $html = $this->get('/aspirants/governor/nyeri')->assertOk()->getContent();

        $this->assertStringContainsString('<a href="'.route('aspirants.show', $candidate).'" class="asp-card">', $html);
        // No link nested inside the card link.
        $this->assertStringNotContainsString('<a href="'.route('aspirants.show', $candidate).'" class="asp-card-action">', $html);
    }

    public function test_linkedin_and_palscity_links_are_saved_and_shown(): void
    {
        $owner = User::factory()->create([
            'gender' => 'female', 'year_of_birth' => 1985, 'county' => 'Nairobi',
            'constituency' => 'Westlands', 'ward' => 'Parklands', 'country_of_residence' => 'Kenya',
        ]);
        $candidate = $this->candidate(['user_id' => $owner->id]);
        $owner->relatedCandidates()->attach($candidate->id, ['relationship' => 'aspirant', 'dashboard_access_enabled' => true]);

        $this->actingAs($owner)->patch(route('aspirant.social-links.update'), [
            'linkedin_url' => 'https://linkedin.com/in/amina',
            'palscity_url' => 'https://palscity.com/amina',
        ])->assertSessionHasNoErrors();

        $candidate->refresh();
        $this->assertSame('https://linkedin.com/in/amina', $candidate->linkedin_url);
        $this->assertSame('https://palscity.com/amina', $candidate->palscity_url);

        $this->get(route('aspirants.show', $candidate))
            ->assertOk()
            ->assertSee('https://linkedin.com/in/amina', false)
            ->assertSee('https://palscity.com/amina', false);
    }
}
