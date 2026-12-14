<?php

namespace Tests\Feature;

use App\Models\AspirantFundingAccount;
use App\Models\Candidate;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Self-service password changes, the theme switch on the dashboards, and the
 * admin-controlled parts of the public support page.
 */
class AccountSettingsAndSupportPageTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'role_id' => Role::idFor(Role::SUPERADMIN)]);
    }

    private function completeUser(): User
    {
        return User::factory()->create([
            'password' => 'OldPass#2027',
            'gender' => 'female',
            'year_of_birth' => 1985,
            'county' => 'Nairobi',
            'constituency' => 'Westlands',
            'ward' => 'Parklands',
            'country_of_residence' => 'Kenya',
        ]);
    }

    private function supportedCandidate(?User $owner = null): Candidate
    {
        $candidate = Candidate::create([
            'name' => 'Amina Wekesa',
            'position_id' => Position::firstOrCreate(['name' => 'Governor'], ['description' => 'Governor'])->id,
            'country' => 'Kenya',
            'approval_status' => 'approved',
            'user_id' => $owner?->id,
        ]);
        $owner?->relatedCandidates()->attach($candidate->id, ['relationship' => 'aspirant', 'dashboard_access_enabled' => true]);
        AspirantFundingAccount::create(['candidate_id' => $candidate->id, 'status' => 'active', 'pitch' => 'Clean water.', 'activated_at' => now()]);

        return $candidate;
    }

    public function test_a_user_changes_their_own_password(): void
    {
        $user = $this->completeUser();

        $this->actingAs($user)->get(route('account.password.edit'))->assertOk()->assertSee('Change password');

        $this->actingAs($user)->from(route('account.password.edit'))->put(route('account.password.update'), [
            'current_password' => 'wrong-password',
            'password' => 'NewPass#2027',
            'password_confirmation' => 'NewPass#2027',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($user)->from(route('account.password.edit'))->put(route('account.password.update'), [
            'current_password' => 'OldPass#2027',
            'password' => 'NewPass#2027',
            'password_confirmation' => 'NewPass#2027',
        ])->assertRedirect(route('account.password.edit'))->assertSessionHas('success');

        $this->assertTrue(Hash::check('NewPass#2027', $user->fresh()->password));
    }

    public function test_an_aspirant_has_a_password_page_in_their_dashboard(): void
    {
        $owner = $this->completeUser();
        $this->supportedCandidate($owner);

        $this->actingAs($owner)->get(route('aspirant.password.edit'))
            ->assertOk()
            ->assertSee('Change password')
            ->assertSee(route('account.password.update'), false);

        $this->actingAs($this->completeUser())->get(route('aspirant.password.edit'))->assertRedirect();
    }

    public function test_admin_and_aspirant_dashboards_ship_the_theme_switch(): void
    {
        $this->actingAs($this->admin())->get(route('funding.settings'))
            ->assertOk()
            ->assertSee("localStorage.getItem('mlk-theme')", false)
            ->assertSee('data-theme-toggle', false);

        $owner = $this->completeUser();
        $this->supportedCandidate($owner);
        $this->actingAs($owner)->get(route('aspirant.support.index'))
            ->assertOk()
            ->assertSee("localStorage.getItem('mlk-theme')", false)
            ->assertSee('data-theme-toggle', false);
    }

    public function test_charges_breakdown_is_hidden_until_the_admin_shows_it(): void
    {
        $candidate = $this->supportedCandidate();

        $this->get(route('aspirants.support', $candidate))
            ->assertOk()
            ->assertDontSee('id="fsBreakdown"', false)
            ->assertDontSee('Platform fee');

        $this->actingAs($this->admin())->put(route('funding.settings.update'), [
            'show_charges' => '1',
            'show_spending_limit' => '1',
        ])->assertSessionHasNoErrors();
        auth()->logout();

        $this->get(route('aspirants.support', $candidate))
            ->assertSee('id="fsBreakdown"', false)
            ->assertSee('platform fee');
    }

    public function test_spending_limit_for_the_position_is_shown_with_the_admin_message(): void
    {
        $owner = $this->completeUser();
        $candidate = $this->supportedCandidate($owner);
        $position = $candidate->position;

        $this->get(route('aspirants.support', $candidate))->assertDontSee('data-spending-limit', false);

        $this->actingAs($this->admin())->put(route('funding.settings.update'), [
            'show_spending_limit' => '1',
            'spending_notice' => 'A {position} aspirant may spend at most {limit}.',
            'limits' => [$position->id => '433000000'],
        ])->assertSessionHasNoErrors();
        $this->assertSame('433000000.00', (string) $position->fresh()->campaign_spending_limit);
        auth()->logout();

        $this->get(route('aspirants.support', $candidate))
            ->assertSee('data-spending-limit', false)
            ->assertSee('A Governor aspirant may spend at most KES 433,000,000.');

        $this->actingAs($owner)->get(route('aspirant.support.index'))
            ->assertSee('A Governor aspirant may spend at most KES 433,000,000.');
        auth()->logout();

        $this->actingAs($this->admin())->put(route('funding.settings.update'), [
            'show_spending_limit' => '0',
            'limits' => [$position->id => '433000000'],
        ]);
        auth()->logout();

        $this->get(route('aspirants.support', $candidate))->assertDontSee('data-spending-limit', false);
    }

    public function test_only_admins_with_charges_access_can_change_page_settings(): void
    {
        $this->actingAs($this->completeUser())
            ->put(route('funding.settings.update'), ['show_charges' => '1'])
            ->assertStatus(302);

        $this->assertDatabaseMissing('settings', ['key' => 'funding_show_charges', 'value' => '1']);
    }
}
