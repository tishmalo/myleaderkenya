<?php

namespace Tests\Feature;

use App\Models\AspirantContribution;
use App\Models\AspirantFundingAccount;
use App\Models\AspirantFundingAgreement;
use App\Models\AspirantWithdrawal;
use App\Models\Candidate;
use App\Models\FundingCharge;
use App\Models\Position;
use App\Models\ResourceLink;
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
            'services.onekitty.redirect_url' => null,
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
            'onekitty.test/kitty/api/contribute/*' => Http::response(['status' => true, 'message' => 'STK sent', 'data' => ['payment_ref' => 'OK-REF-1', 'checkout_request_id' => 'ws_CO_TEST_1']]),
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

        // Before activation the page opens but takes no money.
        $this->get(route('aspirants.support', $candidate))->assertOk()
            ->assertSee('Amina Wekesa is not taking support at the moment.')
            ->assertDontSee('id="fsForm"', false);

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

        // Approving moves no money: the admin is told to send it from OneKitty, and the aspirant that it is on its way.
        $this->actingAs($admin)->patch(route('funding.withdrawals.review', $withdrawal), ['action' => 'approve'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->get(route('funding.withdrawals'))->assertOk()
            ->assertSee('data-payout-steps', false)
            ->assertSee('Approved, but not sent yet. This site cannot send money.')
            ->assertSee('KES 1,000.00')
            ->assertSee('0712345678');
        $this->actingAs($owner)->get(route('aspirant.support.index'))->assertOk()
            ->assertSee('data-payout-pending', false);

        $this->actingAs($admin)->patch(route('funding.withdrawals.review', $withdrawal), ['action' => 'pay'])
            ->assertSessionHasErrors('payout_reference');
        $this->actingAs($admin)->patch(route('funding.withdrawals.review', $withdrawal), ['action' => 'pay', 'payout_reference' => 'QWE123RTY'])
            ->assertSessionHasNoErrors();
        $this->actingAs($admin)->get(route('funding.withdrawals'))->assertOk()->assertDontSee('data-payout-steps', false);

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
            'signature_name' => 'Amina Wekesa',
            'agreement_accepted' => '1',
        ])->assertSessionHasNoErrors();

        $account = AspirantFundingAccount::query()->where('candidate_id', $candidate->id)->firstOrFail();
        $this->assertSame('requested', $account->status);

        $this->actingAs($this->admin())->get(route('funding.index'))->assertOk()->assertSee('Amina Wekesa')->assertSee('Requested');
    }

    public function test_a_new_request_needs_the_signed_undertaking_and_keeps_the_text_as_signed(): void
    {
        $owner = $this->aspirantUser();
        $candidate = $this->candidate($owner);
        $pitch = 'I am running to fix our roads and markets; help me reach every ward.';

        // The dashboard offers the undertaking with all three logos before the request goes.
        $this->actingAs($owner)->get(route('aspirant.support.index'))->assertOk()
            ->assertSee('type="button" data-open-agreement', false)
            ->assertSee('Aspirant Code of Conduct and')
            ->assertSee('Lawful use of contributions')
            ->assertSee('images/myleader.png', false)
            ->assertSee('images/agreement/onekitty-logo.svg', false)
            ->assertSee('images/agreement/kenya-coat-of-arms.png', false);

        // Unsigned, or signed with one word, or without ticking the box: refused.
        foreach ([[], ['signature_name' => 'Amina', 'agreement_accepted' => '1'], ['signature_name' => 'Amina Wekesa']] as $signature) {
            $this->actingAs($owner)->post(route('aspirant.support.activation'), ['pitch' => $pitch] + $signature)
                ->assertSessionHasErrors();
        }
        $this->assertSame(0, AspirantFundingAccount::count());
        $this->assertSame(0, AspirantFundingAgreement::count());

        $this->actingAs($owner)
            ->withServerVariables(['REMOTE_ADDR' => '102.68.1.20', 'HTTP_USER_AGENT' => 'TestBrowser/1.0'])
            ->post(route('aspirant.support.activation'), ['pitch' => $pitch, 'signature_name' => ' Amina Wekesa ', 'agreement_accepted' => '1'])
            ->assertSessionHasNoErrors();

        $agreement = AspirantFundingAgreement::sole();
        $account = AspirantFundingAccount::sole();
        $this->assertSame('requested', $account->status);
        $this->assertSame($account->id, $agreement->funding_account_id);
        $this->assertSame($owner->id, $agreement->user_id);
        $this->assertSame('Amina Wekesa', $agreement->signed_name);
        $this->assertSame(config('funding.agreement.version'), $agreement->version);
        $this->assertSame('102.68.1.20', $agreement->ip_address);
        $this->assertSame('TestBrowser/1.0', $agreement->user_agent);
        $this->assertStringContainsString('Amina Wekesa', $agreement->body);
        $this->assertTrue($agreement->isIntact());

        // Signed once: updating the request does not ask again.
        $this->actingAs($owner)->post(route('aspirant.support.activation'), ['pitch' => $pitch.' Updated.'])->assertSessionHasNoErrors();
        $this->assertSame(1, AspirantFundingAgreement::count());

        // The aspirant and the admin can open the signed copy to print.
        $this->actingAs($owner)->get(route('aspirant.support.index'))->assertSee(route('aspirant.support.agreement'), false)->assertDontSee('type="button" data-open-agreement', false);
        $this->actingAs($owner)->get(route('aspirant.support.agreement'))->assertOk()
            ->assertSee('Signed electronically')
            ->assertSee($agreement->content_hash)
            ->assertSee('102.68.1.20');
        $this->actingAs($this->admin())->get(route('funding.index'))->assertOk()
            ->assertSee(route('funding.agreements.show', $agreement), false);
        $this->actingAs($this->admin())->get(route('funding.agreements.show', $agreement))->assertOk()->assertSee('Amina Wekesa');

        // Someone without funding access cannot open it.
        $this->actingAs(User::factory()->create())->get(route('funding.agreements.show', $agreement))->assertRedirect();

        // A new version of the text is signed on the next new request.
        config(['funding.agreement.version' => '2027-01']);
        $this->assertTrue(app(\App\Services\Web\AspirantFundingService::class)->needsAgreement($candidate));
    }

    public function test_the_coat_of_arms_can_be_left_off_the_undertaking(): void
    {
        config(['funding.agreement.show_coat_of_arms' => false]);
        $owner = $this->aspirantUser();
        $this->candidate($owner);

        $this->actingAs($owner)->get(route('aspirant.support.index'))->assertOk()
            ->assertSee('images/agreement/onekitty-logo.svg', false)
            ->assertDontSee('kenya-coat-of-arms.png', false);
    }

    public function test_aspirants_already_receiving_contributions_are_not_asked_to_sign(): void
    {
        $owner = $this->aspirantUser();
        $candidate = $this->candidate($owner);
        $this->openFunding($candidate);

        $this->actingAs($owner)->post(route('aspirant.support.activation'), [
            'pitch' => 'Updated story for my supporters about roads and markets.',
        ])->assertSessionHasNoErrors();
        $this->assertSame(0, AspirantFundingAgreement::count());
        $this->actingAs($this->admin())->get(route('funding.index'))->assertSee('No signed undertaking');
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

    public function test_the_callback_alone_settles_a_contribution_without_calling_onekitty(): void
    {
        $this->fakeContribute();
        $candidate = $this->candidate();
        $this->openFunding($candidate);
        $contribution = $this->contribute($candidate);
        $this->assertSame('ws_CO_TEST_1', $contribution->checkout_request_id);

        // While waiting, the tracking page and its status poll only read our own record.
        $this->get(route('contributions.track', $contribution->tracking_token))->assertOk()->assertSee('Waiting for your payment');
        $this->getJson(route('contributions.status', $contribution->tracking_token))->assertOk()->assertJson(['status' => 'pending']);

        $this->kittyCallback($contribution)->assertOk()->assertJson(['result' => 'paid']);

        $this->getJson(route('contributions.status', $contribution->tracking_token))
            ->assertOk()
            ->assertJson(['status' => 'paid', 'message' => 'Payment received. Thank you!']);
        $this->get(route('contributions.track', $contribution->tracking_token))->assertOk()->assertSee('Thank you for your contribution');

        Http::assertNotSent(fn (HttpRequest $request) => str_contains($request->url(), '/developer/'));
    }

    public function test_a_callback_is_matched_by_the_stk_request_id(): void
    {
        $this->fakeContribute();
        $candidate = $this->candidate();
        $this->openFunding($candidate);
        $contribution = $this->contribute($candidate);

        $this->kittyCallback($contribution, ['third_party_reference' => '', 'payment_ref' => 'OK-UNKNOWN', 'request_reference' => 'ws_CO_TEST_1', 'transaction_code' => 'STKMATCH1'])
            ->assertOk()
            ->assertJson(['result' => 'paid']);

        $this->assertSame('STKMATCH1', $contribution->refresh()->transaction_code);
        $this->assertSame('paid', $contribution->status);
    }

    public function test_contributions_with_no_callback_are_closed_after_a_day_and_a_late_callback_still_counts(): void
    {
        $this->fakeContribute();
        $candidate = $this->candidate();
        $this->openFunding($candidate);
        $stale = $this->contribute($candidate);
        $fresh = $this->contribute($candidate);
        $stale->forceFill(['created_at' => now()->subHours(25)])->save();

        $this->artisan('funding:reconcile')->expectsOutputToContain('Closed 1')->assertSuccessful();

        $this->assertSame('failed', $stale->refresh()->status);
        $this->assertSame('No payment confirmation was received from OneKitty.', $stale->result_desc);
        $this->assertSame('pending', $fresh->refresh()->status);

        $this->kittyCallback($stale)->assertOk()->assertJson(['result' => 'paid']);
        $this->assertSame('paid', $stale->refresh()->status);
    }

    public function test_every_callback_is_logged_and_shown_to_the_admin(): void
    {
        $this->fakeContribute();
        $candidate = $this->candidate();
        $this->openFunding($candidate);
        $contribution = $this->contribute($candidate);

        $this->actingAs($this->admin())->get(route('funding.index'))
            ->assertOk()
            ->assertSee('No callback has ever reached this site.');

        $this->postJson(route('onekitty.callback'), ['result_code' => '0', 'third_party_reference' => $contribution->reference])->assertForbidden();
        $this->kittyCallback($contribution)->assertOk();

        $logs = \App\Models\OnekittyCallbackLog::query()->orderBy('id')->get();
        $this->assertSame(['forbidden', 'paid'], $logs->pluck('result')->all());
        $this->assertSame($contribution->id, $logs[1]->aspirant_contribution_id);
        $this->assertSame($contribution->reference, $logs[1]->reference);
        $this->assertArrayNotHasKey('token', $logs[1]->payload);

        $this->actingAs($this->admin())->get(route('funding.index'))
            ->assertOk()
            ->assertDontSee('No callback has ever reached this site.')
            ->assertSee('Rejected: wrong or missing token')
            ->assertSee('Recorded as paid');
    }

    public function test_admin_withdrawal_fees_come_out_of_the_withdrawal_only(): void
    {
        Notification::fake();
        $this->fakeContribute();
        \App\Models\FundingCharge::query()->delete();

        $this->actingAs($this->admin())
            ->post(route('funding.charges.store'), ['name' => 'Payout fee', 'applies_to' => 'withdrawal', 'type' => 'percent', 'value' => 5, 'is_active' => 1])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->admin())
            ->post(route('funding.charges.store'), ['name' => 'Transfer cost', 'applies_to' => 'withdrawal', 'type' => 'fixed', 'value' => 50, 'is_active' => 1])
            ->assertSessionHasNoErrors();

        $owner = $this->aspirantUser();
        $candidate = $this->candidate($owner);
        $this->openFunding($candidate);
        $contribution = $this->contribute($candidate, ['amount' => 2000]);
        $this->kittyCallback($contribution, ['amount' => '2000']);

        // Withdrawal charges do not touch contributions.
        $contribution->refresh();
        $this->assertEquals(0.0, (float) $contribution->fees_total);
        $this->assertEquals(2000.0, (float) $contribution->net_amount);

        $this->actingAs($owner)->get(route('aspirant.support.index'))
            ->assertOk()
            ->assertSee('Withdrawal fees, taken from the amount you withdraw: Payout fee 5%, Transfer cost KES 50.00.');

        $this->actingAs($owner)->post(route('aspirant.support.withdrawals.store'), [
            'amount' => 1000, 'usage_category' => 'transport', 'usage_description' => 'Fuel for the county tour vehicles.',
            'payout_method' => 'mpesa', 'payout_account' => '0712345678',
        ])->assertSessionHasNoErrors();

        $withdrawal = AspirantWithdrawal::query()->sole();
        $this->assertEquals(1000.0, (float) $withdrawal->amount);
        $this->assertEquals(100.0, (float) $withdrawal->fees_total);
        $this->assertEquals(900.0, (float) $withdrawal->net_amount);
        $this->assertSame(['Payout fee', 'Transfer cost'], array_column($withdrawal->fee_breakdown, 'name'));

        $this->actingAs($this->admin())->get(route('funding.withdrawals'))
            ->assertOk()
            ->assertSee('pay out KES 900.00');

        // The whole 1,000 leaves the balance; the aspirant receives 900.
        $this->actingAs($owner)->get(route('aspirant.support.index'))->assertOk()->assertSee('you receive KES 900.00');

        // A withdrawal the fees would swallow whole is refused.
        \App\Models\FundingCharge::query()->where('name', 'Transfer cost')->update(['value' => 5000]);
        $this->actingAs($owner)->post(route('aspirant.support.withdrawals.store'), [
            'amount' => 200, 'usage_category' => 'transport', 'usage_description' => 'Fuel for the county tour vehicles.',
            'payout_method' => 'mpesa', 'payout_account' => '0712345678',
        ])->assertSessionHasErrors('amount');
    }

    public function test_the_dashboard_opens_with_contributions_charts_and_a_marked_history(): void
    {
        Notification::fake();
        $this->fakeContribute();
        $owner = $this->aspirantUser();
        $candidate = $this->candidate($owner);
        $this->openFunding($candidate);

        $paid = $this->contribute($candidate, ['amount' => 1000, 'name' => 'Paid Supporter']);
        $this->kittyCallback($paid);
        $this->contribute($candidate, ['amount' => 300, 'name' => 'Waiting Supporter']);

        $html = (string) $this->actingAs($owner)->get(route('aspirant.support.index'))->assertOk()->getContent();

        $this->assertStringContainsString('id="fundLineChart"', $html);
        $this->assertStringContainsString('id="fundBarChart"', $html);
        $this->assertStringContainsString('Paid Supporter', $html);
        $this->assertStringContainsString('Waiting Supporter', $html);
        $this->assertStringContainsString('fund-tl-dot paid', $html);
        $this->assertStringContainsString('fund-tl-dot pending', $html);
        $this->assertLessThan(strpos($html, '<h2>Your support page</h2>'), strpos($html, 'id="contributions"'));
        $this->assertLessThan(strpos($html, '<h2>Withdraw</h2>'), strpos($html, 'id="contributions"'));

        $series = app(\App\Services\Web\AspirantFundingService::class)->activitySeries($candidate->id);
        $this->assertSame('day', $series['unit']);
        $this->assertEquals(1000.0, array_sum($series['raised']));
        $this->assertEquals(1000.0, end($series['raisedTotal']));
        $this->assertEquals(0.0, array_sum($series['spent']));
    }

    public function test_the_profile_leads_with_contributions_and_ends_with_pages_and_links(): void
    {
        $candidate = $this->candidate();
        $candidate->update(['slug' => 'amina-wekesa']);
        $this->openFunding($candidate)->update(['goal_amount' => 10000]);
        ResourceLink::create([
            'platform' => 'facebook_page',
            'title' => 'Amina Facebook',
            'url' => 'https://www.facebook.com/amina',
            'candidate_id' => $candidate->id,
            'approval_status' => ResourceLink::STATUS_APPROVED,
        ]);

        $this->fakeContribute();
        $this->kittyCallback($this->contribute($candidate))->assertOk();

        $html = (string) $this->get(route('aspirants.show', $candidate))
            ->assertOk()
            ->assertSee('Support this campaign')
            ->assertSee('KES 1,000')
            ->assertSee('10%')
            ->getContent();

        $contributions = strpos($html, 'data-profile-contributions');
        $links = strpos($html, 'data-pages-links');
        $this->assertNotFalse($contributions);
        $this->assertNotFalse($links);
        $main = strpos($html, '<main');
        $this->assertNotFalse($main);
        $this->assertLessThan(strpos($html, 'class="profile-card-title"', $main), $contributions, 'Contributions come before every other profile section.');
        $this->assertGreaterThan(strrpos($html, 'class="profile-card-title"'), $links, 'Pages & Links come after every other profile section.');
    }

    public function test_the_profile_shows_no_contributions_card_without_an_open_account(): void
    {
        $candidate = $this->candidate();
        $candidate->update(['slug' => 'amina-wekesa']);

        $this->get(route('aspirants.show', $candidate))->assertOk()->assertDontSee('data-profile-contributions', false);
    }

    public function test_the_support_page_puts_the_pitch_and_totals_above_the_form(): void
    {
        $candidate = $this->candidate();
        $candidate->update(['slug' => 'amina-wekesa']);
        $this->openFunding($candidate);

        $this->get(route('aspirants.support', $candidate))
            ->assertOk()
            ->assertSeeInOrder(['From Amina Wekesa', 'Help me bring clean water to every ward.', 'Raised so far', 'Make a contribution', 'How the money is used']);
    }

    public function test_checkout_payments_carry_the_redirect_url_and_stk_pushes_do_not(): void
    {
        $this->fakeContribute();
        $candidate = $this->candidate();
        $candidate->update(['slug' => 'amina-wekesa']);
        $this->openFunding($candidate);

        // Default: the contribution's own tracking page.
        $card = $this->contribute($candidate, ['channel' => 'checkout']);
        Http::assertSent(fn (HttpRequest $request) => $request['external_ref'] === $card->reference
            && $request['is_checkout'] === true
            && $request['redirect_url'] === route('contributions.track', $card->tracking_token));

        // ONEKITTY_REDIRECT_URL, with our reference and tracking token added.
        config(['services.onekitty.redirect_url' => 'https://example.test/thanks?from=onekitty']);
        $second = $this->contribute($candidate, ['channel' => 'checkout']);
        Http::assertSent(fn (HttpRequest $request) => $request['external_ref'] === $second->reference
            && $request['redirect_url'] === 'https://example.test/thanks?from=onekitty&ref='.$second->reference.'&token='.$second->tracking_token);

        // M-Pesa STK: OneKitty ignores redirect_url, so it is not sent.
        $stk = $this->contribute($candidate);
        Http::assertSent(fn (HttpRequest $request) => $request['external_ref'] === $stk->reference
            && $request['is_checkout'] === false
            && ! isset($request['redirect_url']));
    }

    public function test_opening_the_callback_url_reports_whether_it_is_live_and_the_token_is_right(): void
    {
        $url = '/webhooks/onekitty/contributions';

        $this->getJson($url.'?token=secret-token')->assertOk()->assertJson(['reachable' => true, 'token' => 'accepted']);
        $this->getJson($url.'?token=nope')->assertOk()->assertJsonPath('token', 'wrong: it does not match ONEKITTY_CALLBACK_TOKEN');
        $this->getJson($url)->assertOk()->assertJsonPath('token', 'missing: add ?token=<ONEKITTY_CALLBACK_TOKEN> to the URL');
        $this->assertDatabaseCount('onekitty_callback_logs', 0);
    }

    public function test_a_success_callback_counts_when_the_amount_is_missing_or_carries_onekitty_charges(): void
    {
        $this->fakeContribute();
        $candidate = $this->candidate();
        $this->openFunding($candidate);

        $noAmount = $this->contribute($candidate);
        $payload = ['result_code' => '0', 'third_party_reference' => $noAmount->reference, 'kitty_id' => 42];
        $this->postJson(route('onekitty.callback', ['token' => 'secret-token']), $payload)->assertOk()->assertJson(['result' => 'paid']);

        $withCharges = $this->contribute($candidate);
        $this->kittyCallback($withCharges, ['amount' => '1030.00', 'charges_total' => '30.00'])->assertOk()->assertJson(['result' => 'paid']);

        $short = $this->contribute($candidate);
        $this->kittyCallback($short, ['amount' => '10.00', 'charges_total' => '0.00'])->assertOk()->assertJson(['result' => 'mismatch']);

        $this->assertSame('paid', $noAmount->fresh()->status);
        $this->assertSame('paid', $withCharges->fresh()->status);
        $this->assertSame('failed', $short->fresh()->status);
    }

    public function test_a_form_encoded_callback_from_a_blocked_ip_on_a_trailing_slash_still_settles(): void
    {
        $this->fakeContribute();
        $candidate = $this->candidate();
        $this->openFunding($candidate);
        $contribution = $this->contribute($candidate);

        // The spam filter's IP block must never stand between OneKitty and the webhook.
        config(['spam_filter.enabled' => true, 'spam_filter.blocked_ips' => ['127.0.0.1']]);

        $this->post('/webhooks/onekitty/contributions/?token=secret-token', [
            'result_code' => '0',
            'third_party_reference' => $contribution->reference,
            'amount' => '1000',
            'transaction_code' => 'RJK32HGEF9',
        ])->assertOk()->assertJson(['result' => 'paid']);

        $this->assertSame('paid', $contribution->fresh()->status);
        $this->assertSame('RJK32HGEF9', $contribution->fresh()->transaction_code);
    }

    public function test_the_support_page_threads_contributions_by_day_under_each_month(): void
    {
        // Four contributions and three callbacks from one test IP exceed the
        // per-IP contribution limit; that limit is not what this test is about.
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $this->fakeContribute();
        $candidate = $this->candidate();
        $candidate->update(['slug' => 'amina-wekesa']);
        $this->openFunding($candidate);

        $paid = [];
        foreach ([['John Supporter', 1000], ['Mary Wanjiru', 500], ['Otieno Kamau', 2500]] as [$name, $amount]) {
            $contribution = $this->contribute($candidate, ['name' => $name, 'amount' => $amount]);
            $this->kittyCallback($contribution)->assertOk();
            $paid[] = $contribution;
        }
        $paid[0]->forceFill(['paid_at' => '2026-12-15 09:00:00'])->save();
        $paid[1]->forceFill(['paid_at' => '2026-12-15 11:30:00'])->save();
        $paid[2]->forceFill(['paid_at' => '2026-11-28 16:00:00'])->save();

        // A contribution still waiting for OneKitty is not on the public timeline.
        $this->contribute($candidate, ['name' => 'Pending Person']);

        $response = $this->get(route('aspirants.support', $candidate))->assertOk();
        $months = $response->viewData('supporterMonths');

        $this->assertSame(['2026-12', '2026-11'], $months->keys()->all());
        $this->assertCount(1, $months['2026-12']['days']);
        $this->assertSame(['Mary Wanjiru', 'John Supporter'], $months['2026-12']['days'][0]['items']->pluck('contributor_name')->all());
        $this->assertEquals(1500.0, $months['2026-12']['days'][0]['total']);

        $response->assertSee('data-supporter-timeline', false)
            ->assertSeeInOrder(['From Amina', 'Contributions', 'December 2026', '15 Dec 2026', 'KES 1,500.00', 'Mary Wanjiru', 'John Supporter', 'November 2026', 'Otieno Kamau', 'Make a contribution'])
            ->assertDontSee('Pending Person');
        $this->assertSame(2, substr_count($response->getContent(), 'class="fs-thread"'));
    }

    public function test_spending_is_threaded_by_day_on_the_support_page_and_the_profile(): void
    {
        $candidate = $this->candidate();
        $candidate->update(['slug' => 'amina-wekesa']);
        $this->openFunding($candidate);
        $this->fakeContribute();
        $this->kittyCallback($this->contribute($candidate, ['name' => 'John Supporter']))->assertOk();

        foreach ([
            ['transport', 'Fuel for the county tour vehicles.', 300, '2026-12-14 10:00:00'],
            ['campaign-materials', 'Posters for the ward tour.', 200, '2026-12-14 15:00:00'],
            ['transport', 'Matatu hire to Gilgil rally.', 100, '2026-11-20 09:00:00'],
            ['transport', 'Still waiting for approval.', 50, null],
        ] as [$category, $description, $amount, $paidAt]) {
            AspirantWithdrawal::create([
                'candidate_id' => $candidate->id, 'amount' => $amount, 'net_amount' => $amount,
                'usage_category' => $category, 'usage_description' => $description,
                'payout_method' => 'mpesa', 'payout_account' => '0712345678',
                'status' => $paidAt ? 'paid' : 'pending', 'paid_at' => $paidAt,
            ]);
        }

        $support = $this->get(route('aspirants.support', $candidate))->assertOk();
        $months = $support->viewData('usageMonths');
        $this->assertSame(['2026-12', '2026-11'], $months->keys()->all());
        $this->assertEquals(500.0, $months['2026-12']['days'][0]['total']);
        $support->assertSee('data-usage-timeline', false)
            ->assertSeeInOrder(['How the money is used', 'December 2026', '14 Dec 2026', '2 payments', 'Spent KES 500.00', 'Posters for the ward tour.', 'Fuel for the county tour vehicles.', 'November 2026', 'Matatu hire to Gilgil rally.'])
            ->assertDontSee('Still waiting for approval.');

        $this->get(route('aspirants.show', $candidate))->assertOk()
            ->assertSee('data-profile-supporter-timeline', false)
            ->assertSee('data-profile-usage-timeline', false)
            ->assertSeeInOrder(['Support this campaign', 'Spent', 'Contributions', 'John Supporter', 'How the money is used', 'Posters for the ward tour.', 'Matatu hire to Gilgil rally.', 'About Amina'])
            ->assertDontSee('Still waiting for approval.');
    }

    public function test_support_opens_the_contributions_page_and_adoption_moved_out_of_the_claim_form(): void
    {
        $candidate = $this->candidate();
        $candidate->update(['slug' => 'amina-wekesa']);

        // The profile's Support button is a plain link to the support page, never the popup.
        $html = (string) $this->get(route('aspirants.show', $candidate))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<a href="[^"]*\/aspirants\/amina-wekesa\/support" class="profile-action primary" data-profile-support>/', $html);
        $this->assertStringNotContainsString('data-aspirant-register-title="Support Aspirant"', $html);

        // Not activated, and still only requested: not taking support, adoption offered.
        foreach ([null, 'requested'] as $status) {
            if ($status) {
                AspirantFundingAccount::create(['candidate_id' => $candidate->id, 'status' => $status]);
            }
            $this->get(route('aspirants.support', $candidate))->assertOk()
                ->assertSee('Amina Wekesa is not taking support at the moment.')
                ->assertSee('data-adopt-aspirant', false)
                ->assertDontSee('Make a contribution')
                ->assertDontSee('Raised so far');
        }

        // Once activated, the form is back and adoption sits beside it.
        $candidate->fundingAccount()->first()->update(['status' => 'active', 'activated_at' => now()]);
        $this->get(route('aspirants.support', $candidate))->assertOk()
            ->assertSee('Make a contribution')
            ->assertSee('data-adopt-aspirant', false)
            ->assertDontSee('not taking support at the moment');

        // The claim form no longer offers adoption; the adopt link opens adoption only.
        $this->get(route('aspirants.register', ['candidate_id' => $candidate->id]))->assertOk()
            ->assertSee('name="submission_mode" value="self"', false)
            ->assertDontSee('Adopt An Aspirant');
        $this->get(route('aspirants.register', ['candidate_id' => $candidate->id, 'submission_mode' => 'adoption']))->assertOk()
            ->assertSee('Adopt An Aspirant')
            ->assertSee('name="submission_mode" value="adoption" checked', false)
            ->assertDontSee('name="submission_mode" value="self"', false)
            ->assertDontSee('name="submission_mode" value="representative"', false);
    }
}
