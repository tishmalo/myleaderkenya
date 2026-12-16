<?php

namespace Tests\Feature;

use App\Contracts\Repositories\Web\PublicPulseSourceAccountRepositoryInterface;
use App\Models\PublicPulseSourceAccount;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * "Remove From Pool" has to take the session out of the working list; the
 * removed rows stay available only behind the "Show removed" filter.
 */
class PublicPulseSessionPoolTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): User
    {
        return User::factory()->create([
            'name' => 'Root Operator',
            'username' => 'root-operator',
            'role' => 'admin',
            'role_id' => Role::idFor(Role::SUPERADMIN),
        ]);
    }

    private function account(string $label): PublicPulseSourceAccount
    {
        return app(PublicPulseSourceAccountRepositoryInterface::class)->create([
            'provider' => 'x_twscrape',
            'label' => $label,
            'username' => 'pulse_x',
            'encrypted_session_payload' => json_encode([
                'cookies' => [
                    ['name' => 'auth_token', 'value' => 'token'],
                    ['name' => 'ct0', 'value' => 'csrf'],
                ],
            ]),
        ]);
    }

    public function test_removing_a_session_takes_it_out_of_the_active_pool(): void
    {
        $admin = $this->superAdmin();
        $account = $this->account('Pool Session One');

        $this->actingAs($admin)
            ->patch(route('public-pulse.x-sessions.replace', $account))
            ->assertRedirect(route('public-pulse.x-sessions.index'))
            ->assertSessionHas('success');

        $this->assertNotNull($account->fresh()->replaced_at);

        $this->actingAs($admin)
            ->get(route('public-pulse.x-sessions.index'))
            ->assertOk()
            ->assertDontSee('Pool Session One');

        $this->actingAs($admin)
            ->get(route('public-pulse.x-sessions.index', ['include_removed' => 1]))
            ->assertOk()
            ->assertSee('Pool Session One')
            ->assertSee('Removed from pool');
    }

    public function test_a_removed_session_is_not_offered_to_the_scrapers_or_health_checks(): void
    {
        $account = $this->account('Pool Session Two');
        $repository = app(PublicPulseSourceAccountRepositoryInterface::class);
        $account = $repository->update($account, ['status' => PublicPulseSourceAccount::STATUS_HEALTHY]);

        $this->assertTrue($repository->activeForProvider('x_twscrape')->contains('id', $account->id));
        $this->assertTrue($repository->accountsDueForHealthCheck()->contains('id', $account->id));

        $repository->update($account, ['replaced_at' => now()]);

        $this->assertFalse($repository->activeForProvider('x_twscrape')->contains('id', $account->id));
        $this->assertFalse($repository->accountsDueForHealthCheck()->contains('id', $account->id));
    }
}
