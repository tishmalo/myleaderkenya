<?php

namespace Tests\Feature;

use App\Models\AspirantContribution;
use App\Models\AspirantFundingAccount;
use App\Models\AspirantWithdrawal;
use App\Models\Candidate;
use App\Models\FundingCharge;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use App\Notifications\FundingEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Aspirant contributions through OneKitty: activation, paying in, the
 * callback, platform charges, withdrawals with a usage, and the usage trail
 * a contributor can follow.
 */
class AspirantFundingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.onekitty.base_url' => 'https://onekitty.test',
            'services.onekitty.kitty_id' => 42,
            'services.onekitty.auth_code' => 'ok_test_code',
            'services.onekitty.callback_token' => 'secret-token',
        ]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'role_id' => Role::idFor(Role::SUPERADMIN)]);
    }

    private function aspirantUser(): User
    {
        return User::factory()->create([
            'gender' => 'female',
            'year_of_birth' => 1985,
            'county' => 'Nairobi',
            'constituency' => 'Westlands',
            'ward' => 'Parklands',
            'country_of_residence' => 'Kenya',
        ]);
    }

    private function candidate(?User $owner = null, string $name = 'Amina Wekesa'): Candidate
    {
        $candidate = Candidate::create([
            'name' => $name,
            'position_id' => Position::firstOrCreate(['name' => 'Governor'], ['description' => 'Governor'])->id,
            'country' => 'Kenya',
            'approval_status' => 'approved',
            'user_id' => $owner?->id,
        ]);

        // Dashboard access comes from an approved aspirant relationship.
        $owner?->relatedCandidates()->attach($candidate->id, ['relationship' => 'aspirant', 'dashboard_access_enabled' => true]);

        return $candidate;
    }

    private function openFunding(Candidate $candidate): AspirantFundingAccount
    {
        return AspirantFundingAccount::create(['candidate_id' => $candidate->id, 'status' => 'active', 'pitch' => 'Help me bring clean water to every ward.', 'activated_at' => now()]);
    }

    private function fakeContribute(): void
    {
        Http::fake([
            'onekitty.test/kitty/api/contribute/*' => Http::response(['status' => true, 'message' => 'STK sent', 'data' => ['payment_ref' => 'OK-REF-1']]),
            // An auth code not yet enabled for the transactions API.
            'onekitty.test/developer/v1/transactions/*' => Http::response(['status' => false, 'message' => 'invalid or inactive API key'], 401),
        ]);
    }

    private function contribute(Candidate $candidate, array $overrides = []): AspirantContribution
    {
        $this->post(route('aspirants.support.store', $candidate), array_merge([
            'amount' => 1000,
            'channel' => 'mpesa',
            'phone' => '0712 345 678',
            'name' => 'John Supporter',
            'email' => 'john@example.com',
            'message' => 'Keep going',
        ], $overrides))->assertRedirect();

        return AspirantContribution::query()->latest('id')->firstOrFail();
    }

    private function kittyCallback(AspirantContribution $contribution, array $overrides = [])
    {
        return $this->postJson(route('onekitty.callback', ['token' => 'secret-token']), array_merge([
            'result_code' => '0',
            'result_desc' => 'The service request is processed successfully.',
            'amount' => (string) (int) $contribution->amount,
            'third_party_reference' => $contribution->reference,
            'payment_ref' => 'OK-REF-1',
            'transaction_code' => 'RJK32HGEF1',
            'kitty_id' => 42,
            'charges_total' => '0.00',
            'currency' => 'KES',
        ], $overrides));
    }

    public function test_admin_opens_contributions_and_the_profile_support_button_follows(): void
    {
        $candidate = $this->candidate();
        $candidate->update(['slug' => 'amina-wekesa']);

        $this->get(route('aspirants.support', $candidate))->assertRedirect(route('aspirants.show', $candidate));

        $this->actingAs($this->admin())
            ->post(route('funding.accounts.store'), ['candidate_id' => $candidate->id, 'goal_amount' => 500000])
            ->assertRedirect();

        $this->assertSame('active', $candidate->fundingAccount()->first()->status);
        auth()->logout();

        $this->get(route('aspirants.support', $candidate))->assertOk()->assertSee('Support Amina Wekesa')->assertDontSee('Platform fee');
        $this->get(route('aspirants.show', $candidate))->assertOk()->assertSee(route('aspirants.support', $candidate), false);
    }

    public function test_a_contribution_starts_an_stk_push_and_keeps_the_admin_charges(): void
    {
        $this->fakeContribute();
        $candidate = $this->candidate();
        $this->openFunding($candidate);
        FundingCharge::create(['name' => 'Transaction cost', 'type' => 'fixed', 'value' => 20, 'is_active' => true, 'sort_order' => 2]);

        $contribution = $this->contribute($candidate);

        $this->assertSame('pending', $contribution->status);
        $this->assertSame('254712345678', $contribution->contributor_phone);
        $this->assertEquals(140.00, (float) $contribution->fees_total); // 12% + KES 20
        $this->assertEquals(860.00, (float) $contribution->net_amount);
        $this->assertSame('OK-REF-1', $contribution->payment_ref);

        Http::assertSent(fn (HttpRequest $request) => str_ends_with($request->url(), '/kitty/api/contribute/')
            && $request['kitty_id'] === 42
            && $request['auth_code'] === 'ok_test_code'
            && $request['amount'] === 1000
            && $request['channel_code'] === 63902
            && $request['phone_number'] === '254712345678'
            && $request['external_ref'] === $contribution->reference
            && $request['is_checkout'] === false);

        $this->get(route('contributions.track', $contribution->tracking_token))
            ->assertOk()
            ->assertSee('Waiting for your payment')
            ->assertSee('Transaction cost');
    }

    public function test_a_closed_or_unconfigured_aspirant_does_not_take_money(): void
    {
        $this->fakeContribute();
        $candidate = $this->candidate();
        $account = $this->openFunding($candidate);
        $account->update(['status' => 'paused']);

        $this->post(route('aspirants.support.store', $candidate), ['amount' => 500, 'channel' => 'mpesa', 'phone' => '0712345678', 'name' => 'X'])
            ->assertSessionHasErrors('amount');

        $account->update(['status' => 'active']);
        config(['services.onekitty.auth_code' => null]);
        $this->post(route('aspirants.support.store', $candidate), ['amount' => 500, 'channel' => 'mpesa', 'phone' => '0712345678', 'name' => 'X'])
            ->assertSessionHasErrors('amount');

        Http::assertNothingSent();
        $this->assertSame(0, AspirantContribution::count());
    }

    public function test_the_callback_confirms_the_payment_and_notifies_both_sides_once(): void
    {
        Notification::fake();
        $this->fakeContribute();
        $owner = $this->aspirantUser();
        $candidate = $this->candidate($owner);
        $this->openFunding($candidate);
        $contribution = $this->contribute($candidate);

        $this->kittyCallback($contribution)->assertOk()->assertJson(['result' => 'paid']);
        $this->kittyCallback($contribution)->assertOk()->assertJson(['result' => 'already-paid']);

        $contribution->refresh();
        $this->assertSame('paid', $contribution->status);
        $this->assertSame('RJK32HGEF1', $contribution->transaction_code);

        Notification::assertSentTo($owner, FundingEmailNotification::class, fn ($n) => $n->templateKey === 'aspirant-contribution-received');
        Notification::assertSentOnDemand(FundingEmailNotification::class, fn ($n, $channels, $notifiable) => $n->templateKey === 'contribution-receipt'
            && $notifiable->routes['mail'] === 'john@example.com');
        Notification::assertCount(2);
    }

    public function test_a_failed_or_short_payment_is_not_credited(): void
    {
        $this->fakeContribute();
        $candidate = $this->candidate();
        $this->openFunding($candidate);

        $cancelled = $this->contribute($candidate);
        $this->kittyCallback($cancelled, ['result_code' => '1032', 'result_desc' => 'Request cancelled by user.'])->assertOk();
        $this->assertSame('failed', $cancelled->refresh()->status);
        $this->assertSame('Request cancelled by user.', $cancelled->result_desc);

        $short = $this->contribute($candidate);
        $this->kittyCallback($short, ['amount' => '10'])->assertOk()->assertJson(['result' => 'mismatch']);
        $this->assertSame('failed', $short->refresh()->status);
        $this->assertSame('The amount received did not match the contribution.', $short->result_desc);
    }

    public function test_the_callback_is_checked_against_onekitty_with_the_auth_code(): void
    {
        $onekittyHasIt = false;
        $reference = null;
        Http::fake([
            'onekitty.test/kitty/api/contribute/*' => Http::response(['status' => true, 'data' => ['payment_ref' => 'OK-REF-1']]),
            'onekitty.test/developer/v1/transactions/*' => function () use (&$onekittyHasIt, &$reference) {
                $items = [['external_ref' => 'SOMEONE-ELSE', 'status' => 'SUCCESS', 'amount' => 1000]];
                if ($onekittyHasIt) {
                    $items[] = ['external_ref' => $reference, 'status' => 'SUCCESS', 'amount' => 1000, 'currency' => 'KES', 'transaction_code' => 'VERIFIED1', 'charges' => 0, 'kitty_id' => 42];
                }

                return Http::response(['status' => true, 'data' => ['items' => $items]]);
            },
        ]);
        $candidate = $this->candidate();
        $this->openFunding($candidate);
        $contribution = $this->contribute($candidate);
        $reference = $contribution->reference;

        // A forged "success" callback for a payment OneKitty never saw.
        $this->kittyCallback($contribution)->assertOk()->assertJson(['result' => 'unverified']);
        $this->assertSame('pending', $contribution->refresh()->status);

        $onekittyHasIt = true;
        $this->kittyCallback($contribution)->assertOk()->assertJson(['result' => 'paid']);
        $this->assertSame('VERIFIED1', $contribution->refresh()->transaction_code);

        Http::assertSent(fn (HttpRequest $request) => str_contains($request->url(), '/developer/v1/transactions/')
            && $request->hasHeader('Authorization', 'Bearer ok_test_code'));
    }

    public function test_the_callback_token_is_enforced_when_configured(): void
    {
        $this->fakeContribute();
        $candidate = $this->candidate();
        $this->openFunding($candidate);
        $contribution = $this->contribute($candidate);

        $this->postJson(route('onekitty.callback'), [
            'result_code' => '0', 'amount' => '1000', 'third_party_reference' => $contribution->reference, 'kitty_id' => 42,
        ])->assertForbidden();
        $this->postJson(route('onekitty.callback', ['token' => 'wrong']), [
            'result_code' => '0', 'amount' => '1000', 'third_party_reference' => $contribution->reference, 'kitty_id' => 42,
        ])->assertForbidden();
        $this->assertSame('pending', $contribution->refresh()->status);

        $this->postJson(route('onekitty.callback', ['token' => 'secret-token']), [
            'result_code' => '0', 'amount' => '1000', 'third_party_reference' => $contribution->reference, 'kitty_id' => 42,
        ])->assertOk();
        $this->assertSame('paid', $contribution->refresh()->status);
    }

    public function test_withdrawals_state_a_usage_and_contributors_see_how_their_money_was_used(): void
    {
        Notification::fake();
        $this->fakeContribute();
        $owner = $this->aspirantUser();
        $candidate = $this->candidate($owner);
        $this->openFunding($candidate);

        $first = $this->contribute($candidate, ['amount' => 1000, 'email' => 'first@example.com']);
        $this->kittyCallback($first);
        $second = $this->contribute($candidate, ['amount' => 500, 'email' => 'second@example.com']);
        $this->kittyCallback($second);
        // Net: 880 + 440 = 1320 after the 12% platform fee.

        $this->actingAs($owner)->get(route('aspirant.support.index'))->assertOk()->assertSee('KES 1,320.00');

        $this->actingAs($owner)->post(route('aspirant.support.withdrawals.store'), [
            'amount' => 2000, 'usage_category' => 'campaign-materials', 'usage_description' => 'Posters and T-shirts for the ward tour.',
            'payout_method' => 'mpesa', 'payout_account' => '0712345678',
        ])->assertSessionHasErrors('amount');

        $this->actingAs($owner)->post(route('aspirant.support.withdrawals.store'), [
            'amount' => 1000, 'usage_category' => 'campaign-materials', 'usage_description' => 'too short',
            'payout_method' => 'mpesa', 'payout_account' => '0712345678',
        ])->assertSessionHasErrors('usage_description');

        $this->actingAs($owner)->post(route('aspirant.support.withdrawals.store'), [
            'amount' => 1000, 'usage_category' => 'campaign-materials', 'usage_description' => 'Printing 2,000 posters for the ward tour.',
            'payout_method' => 'mpesa', 'payout_account' => '0712345678',
        ])->assertSessionHasNoErrors();
        $withdrawal = AspirantWithdrawal::query()->firstOrFail();
        $this->assertSame('pending', $withdrawal->status);

        // Only 320 is left to request while 1,000 is in review.
        $this->actingAs($owner)->post(route('aspirant.support.withdrawals.store'), [
            'amount' => 500, 'usage_category' => 'transport', 'usage_description' => 'Fuel for the county tour vehicles.',
            'payout_method' => 'mpesa', 'payout_account' => '0712345678',
        ])->assertSessionHasErrors('amount');

        $admin = $this->admin();
        $this->actingAs($admin)->patch(route('funding.withdrawals.review', $withdrawal), ['action' => 'pay'])
            ->assertSessionHasErrors('payout_reference');
        $this->actingAs($admin)->patch(route('funding.withdrawals.review', $withdrawal), ['action' => 'pay', 'payout_reference' => 'QWE123RTY'])
            ->assertSessionHasNoErrors();

        $withdrawal->refresh();
        $this->assertSame('paid', $withdrawal->status);
        // Oldest money first: all 880 of the first contribution, then 120 of the second.
        $this->assertEquals(880.0, (float) $first->allocations()->sum('amount'));
        $this->assertEquals(120.0, (float) $second->allocations()->sum('amount'));

        auth()->logout();
        $this->get(route('contributions.track', $first->tracking_token))
            ->assertOk()
            ->assertSee('Printing 2,000 posters for the ward tour.')
            ->assertSee('KES 880.00 of your money', false);
        $this->get(route('contributions.track', $second->tracking_token))
            ->assertOk()
            ->assertSee('KES 320.00'); // not yet used

        Notification::assertSentTo($owner, FundingEmailNotification::class, fn ($n) => $n->templateKey === 'aspirant-withdrawal-update');
        Notification::assertSentOnDemand(FundingEmailNotification::class, fn ($n, $channels, $notifiable) => $n->templateKey === 'contribution-usage-update'
            && $notifiable->routes['mail'] === 'second@example.com');

        // The public support page shows the usage too.
        $this->get(route('aspirants.support', $candidate))->assertOk()->assertSee('Campaign materials &amp; branding', false);
    }

    public function test_an_aspirant_asks_for_activation_and_the_admin_sees_the_request(): void
    {
        $owner = $this->aspirantUser();
        $candidate = $this->candidate($owner);

        $this->actingAs($owner)->get(route('aspirant.support.index'))->assertOk()->assertSee('Request activation');
        $this->actingAs($owner)->post(route('aspirant.support.activation'), [
            'pitch' => 'I am running to fix our roads and markets; help me reach every ward.',
            'goal_amount' => 200000,
        ])->assertSessionHasNoErrors();

        $account = AspirantFundingAccount::query()->where('candidate_id', $candidate->id)->firstOrFail();
        $this->assertSame('requested', $account->status);

        $this->actingAs($this->admin())->get(route('funding.index'))->assertOk()->assertSee('Amina Wekesa')->assertSee('Requested');
    }

    public function test_charges_are_managed_by_the_admin_and_only_with_permission(): void
    {
        $this->actingAs($this->admin())
            ->post(route('funding.charges.store'), ['name' => 'Card fee', 'type' => 'percent', 'value' => 3.5, 'is_active' => 1])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('funding_charges', ['name' => 'Card fee', 'type' => 'percent']);

        $member = User::factory()->create();
        $this->actingAs($member)->get(route('funding.charges'))->assertStatus(302);
        $this->actingAs($member)->post(route('funding.charges.store'), ['name' => 'X', 'type' => 'fixed', 'value' => 1])->assertStatus(302);
        $this->assertDatabaseMissing('funding_charges', ['name' => 'X']);
    }

    public function test_a_signed_in_contributor_finds_a_guest_contribution_under_their_account(): void
    {
        $this->fakeContribute();
        $candidate = $this->candidate();
        $this->openFunding($candidate);
        $contribution = $this->contribute($candidate, ['email' => 'jane@example.com']);
        $this->kittyCallback($contribution);

        $jane = User::factory()->create([
            'email' => 'jane@example.com', 'gender' => 'female', 'year_of_birth' => 1990, 'county' => 'Nairobi',
            'constituency' => 'Westlands', 'ward' => 'Parklands', 'country_of_residence' => 'Kenya',
        ]);
        $this->actingAs($jane)->get(route('contributions.track', $contribution->tracking_token))->assertOk();
        $this->assertSame($jane->id, $contribution->refresh()->user_id);

        $this->actingAs($jane)->get(route('account.contributions.index'))->assertOk()->assertSee('Amina Wekesa')->assertSee('KES 1,000.00');
        $this->getJson(route('contributions.status', $contribution->tracking_token))->assertOk()->assertJson(['status' => 'paid']);
        $this->get(route('contributions.track', str_repeat('x', 48)))->assertNotFound();
    }

    public function test_the_reconcile_run_settles_payments_whose_callback_never_came(): void
    {
        $reference = null;
        Http::fake([
            'onekitty.test/kitty/api/contribute/*' => Http::response(['status' => true, 'data' => ['payment_ref' => 'OK-REF-1']]),
            'onekitty.test/developer/v1/transactions/*' => function () use (&$reference) {
                return Http::response(['status' => true, 'data' => ['items' => [
                    ['external_ref' => $reference, 'status' => 'SUCCESS', 'amount' => 1000, 'currency' => 'KES', 'transaction_code' => 'LATE1', 'kitty_id' => 42],
                ]]]);
            },
        ]);
        $candidate = $this->candidate();
        $this->openFunding($candidate);
        $contribution = $this->contribute($candidate);
        $reference = $contribution->reference;
        $contribution->forceFill(['created_at' => now()->subMinutes(3)])->save();

        $this->artisan('funding:reconcile')->expectsOutputToContain('Settled 1')->assertSuccessful();

        $this->assertSame('paid', $contribution->refresh()->status);
        $this->assertSame('LATE1', $contribution->transaction_code);
    }

    public function test_a_rejected_auth_code_does_not_strand_a_paid_contribution(): void
    {
        Notification::fake();
        Http::fake([
            'onekitty.test/kitty/api/contribute/*' => Http::response(['status' => true, 'data' => ['checkout_request_id' => 'ws_CO_TEST_1']]),
            'onekitty.test/developer/v1/transactions/*' => Http::response(['status' => false, 'message' => 'invalid or inactive API key'], 401),
        ]);
        $candidate = $this->candidate();
        $this->openFunding($candidate);
        $contribution = $this->contribute($candidate);
        $this->assertSame('ws_CO_TEST_1', $contribution->checkout_request_id);

        // Lookups fail, but an old contribution is never written off as unpaid.
        $contribution->forceFill(['created_at' => now()->subDays(2)])->save();
        $this->artisan('funding:reconcile')->assertSuccessful();
        $this->assertSame('pending', $contribution->refresh()->status);

        // The admin sees why it cannot be checked.
        $this->actingAs($this->admin())
            ->get(route('funding.contributions'))
            ->assertOk()
            ->assertSee('Payments cannot be checked with OneKitty')
            ->assertSee('invalid or inactive API key');

        // The token-protected callback, matched by the STK request ID, records it.
        $this->postJson(route('onekitty.callback', ['token' => 'secret-token']), [
            'result_code' => '0', 'amount' => '1000', 'third_party_reference' => '', 'request_reference' => 'ws_CO_TEST_1',
            'transaction_code' => 'CALLBACK1', 'kitty_id' => 42,
        ])->assertOk()->assertJson(['result' => 'paid']);

        $contribution->refresh();
        $this->assertSame('paid', $contribution->status);
        $this->assertSame('CALLBACK1', $contribution->transaction_code);
    }

    public function test_a_contribution_is_found_by_its_stk_request_id_when_the_reference_is_missing(): void
    {
        Http::fake([
            'onekitty.test/kitty/api/contribute/*' => Http::response(['status' => true, 'data' => ['checkout_request_id' => 'ws_CO_TEST_2']]),
            'onekitty.test/developer/v1/transactions/*' => function (HttpRequest $request) {
                $items = ($request->data()['reference'] ?? null) === 'ws_CO_TEST_2'
                    ? [['external_ref' => '', 'status' => 'SUCCESS', 'amount' => 1000, 'currency' => 'KES', 'transaction_code' => 'BYSTK1', 'kitty_id' => 42]]
                    : [];

                return Http::response(['status' => true, 'data' => ['items' => $items]]);
            },
        ]);
        $candidate = $this->candidate();
        $this->openFunding($candidate);
        $contribution = $this->contribute($candidate);

        $this->getJson(route('contributions.status', $contribution->tracking_token))
            ->assertOk()
            ->assertJson(['status' => 'paid']);

        $this->assertSame('BYSTK1', $contribution->refresh()->transaction_code);
    }
}
