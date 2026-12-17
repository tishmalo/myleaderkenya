<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Administrators create aspirant login accounts; the aspirant must replace
 * the admin-chosen password before using the site.
 */
class AdminAspirantAccountTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'role_id' => Role::idFor(Role::SUPERADMIN)]);
    }

    private function position(): Position
    {
        return Position::firstOrCreate(['name' => 'Governor'], ['description' => 'Governor']);
    }

    private function candidate(): Candidate
    {
        return Candidate::create([
            'name' => 'Amina Wekesa',
            'email' => 'amina@example.com',
            'position_id' => $this->position()->id,
            'country' => 'Kenya',
            'county' => 'Nairobi',
            'approval_status' => 'approved',
        ]);
    }

    public function test_admin_creates_aspirant_with_login_account_and_generated_password(): void
    {
        $response = $this->actingAs($this->admin())->post(route('candidates.store'), [
            'name' => 'Baraka Otieno',
            'email' => 'baraka@example.com',
            'position_id' => $this->position()->id,
            'create_account' => '1',
        ]);

        $candidate = Candidate::where('name', 'Baraka Otieno')->firstOrFail();
        $response->assertRedirect(route('candidates.edit', $candidate).'#account');

        $credentials = session('account_credentials');
        $this->assertSame('baraka@example.com', $credentials['email']);
        $this->assertSame(12, strlen($credentials['password']));

        $user = $candidate->fresh()->user;
        $this->assertNotNull($user);
        $this->assertTrue($user->must_change_password);
        $this->assertTrue((bool) $user->is_aspirant);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check($credentials['password'], $user->password));
        $this->assertDatabaseHas('candidate_user_relationships', [
            'user_id' => $user->id,
            'candidate_id' => $candidate->id,
            'relationship' => 'aspirant',
            'dashboard_access_enabled' => true,
        ]);
    }

    public function test_create_form_rejects_an_email_already_in_use(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->actingAs($this->admin())->post(route('candidates.store'), [
            'name' => 'Baraka Otieno',
            'position_id' => $this->position()->id,
            'create_account' => '1',
            'account_email' => 'taken@example.com',
        ])->assertSessionHasErrors('account_email');

        $this->assertDatabaseMissing('candidates', ['name' => 'Baraka Otieno']);
    }

    public function test_admin_creates_account_for_existing_aspirant_with_chosen_password(): void
    {
        $candidate = $this->candidate();

        $this->actingAs($this->admin())->post(route('candidates.account.store', $candidate), [
            'account_email' => 'amina.login@example.com',
            'account_password' => 'TempPass#2027',
            'account_password_confirmation' => 'TempPass#2027',
        ])->assertRedirect(route('candidates.edit', $candidate).'#account');

        $this->assertNull(session('account_credentials')['password']);

        $user = $candidate->fresh()->user;
        $this->assertSame('amina.login@example.com', $user->email);
        $this->assertSame('Nairobi', $user->county);
        $this->assertTrue($user->must_change_password);

        $this->actingAs($this->admin())->post(route('candidates.account.store', $candidate), [
            'account_email' => 'another@example.com',
        ])->assertSessionHasErrors('account_email');
    }

    public function test_aspirant_must_change_admin_password_before_using_the_dashboard(): void
    {
        $candidate = $this->candidate();
        $this->actingAs($this->admin())->post(route('candidates.account.store', $candidate), [
            'account_email' => 'amina@example.com',
            'account_password' => 'TempPass#2027',
            'account_password_confirmation' => 'TempPass#2027',
        ]);
        auth()->logout();

        $this->post(route('login'), ['email' => 'amina@example.com', 'password' => 'TempPass#2027']);
        $this->assertAuthenticated();

        $this->get(route('aspirant.dashboard'))->assertRedirect(route('account.password.force.edit'));
        $this->get(route('my-account'))->assertRedirect(route('account.password.force.edit'));
        $this->get(route('account.password.force.edit'))->assertOk()->assertSee('Change your password');

        $this->put(route('account.password.force.update'), [
            'password' => 'TempPass#2027',
            'password_confirmation' => 'TempPass#2027',
        ])->assertSessionHasErrors('password');

        $this->put(route('account.password.force.update'), [
            'password' => 'MyOwnPass#2027',
            'password_confirmation' => 'MyOwnPass#2027',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $user = $candidate->fresh()->user;
        $this->assertFalse($user->must_change_password);
        $this->assertTrue(Hash::check('MyOwnPass#2027', $user->password));
        $this->assertNotSame(route('account.password.force.edit'), $this->get(route('aspirant.dashboard'))->headers->get('Location'));
    }

    public function test_admin_setting_a_password_requires_a_change_and_a_self_chosen_password_clears_it(): void
    {
        $candidate = $this->candidate();
        $owner = User::factory()->create();
        $candidate->forceFill(['user_id' => $owner->id])->save();

        $this->actingAs($this->admin())->post(route('candidates.password.update', $candidate), [
            'password' => 'AdminSet#2027',
            'password_confirmation' => 'AdminSet#2027',
        ])->assertSessionHasNoErrors();
        $this->assertTrue($owner->fresh()->must_change_password);

        // Any password the user sets themselves clears the flag.
        $owner = $owner->fresh();
        $owner->forceFill(['password' => 'ResetByLink#2027'])->save();
        $this->assertFalse($owner->fresh()->must_change_password);
    }

    public function test_admin_login_as_is_not_blocked_by_the_password_change(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['must_change_password' => true])->save();

        $this->actingAs($user)
            ->withSession(['impersonator_admin_id' => $this->admin()->id])
            ->get(route('account.profile.edit'))
            ->assertOk();

        $this->actingAs($user)
            ->withSession([])
            ->flushSession()
            ->get(route('account.profile.edit'))
            ->assertRedirect(route('account.password.force.edit'));
    }

    public function test_only_admins_with_aspirant_access_can_create_accounts(): void
    {
        $candidate = $this->candidate();

        $this->actingAs(User::factory()->create())
            ->post(route('candidates.account.store', $candidate), ['account_email' => 'x@example.com'])
            ->assertStatus(302);

        $this->assertNull($candidate->fresh()->user_id);
    }
}
