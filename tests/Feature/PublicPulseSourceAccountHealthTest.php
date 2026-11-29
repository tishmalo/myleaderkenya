<?php

namespace Tests\Feature;

use App\Contracts\Repositories\Web\PublicPulseSourceAccountRepositoryInterface;
use App\Models\PublicPulseSourceAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A freshly saved X session gets health checked right away; that first write
 * must not send null failure counters to the database.
 */
class PublicPulseSourceAccountHealthTest extends TestCase
{
    use RefreshDatabase;

    private function repository(): PublicPulseSourceAccountRepositoryInterface
    {
        return app(PublicPulseSourceAccountRepositoryInterface::class);
    }

    private function account(): PublicPulseSourceAccount
    {
        return $this->repository()->create([
            'provider' => 'x_twscrape',
            'label' => 'Primary',
            'username' => 'pulse_x',
            'encrypted_session_payload' => json_encode([
                'cookies' => [
                    ['name' => 'auth_token', 'value' => 'token'],
                    ['name' => 'ct0', 'value' => 'csrf'],
                ],
            ]),
        ]);
    }

    public function test_a_new_account_records_a_healthy_check_without_null_counters(): void
    {
        $account = $this->account();

        $this->assertSame(0, $account->failure_count);
        $this->assertSame(0, $account->consecutive_failure_count);

        $updated = $this->repository()->recordHealth($account, [
            'status' => PublicPulseSourceAccount::STATUS_HEALTHY,
            'result_count' => 12,
        ]);

        $this->assertSame(PublicPulseSourceAccount::STATUS_HEALTHY, $updated->status);
        $this->assertSame(0, $updated->failure_count);
        $this->assertSame(0, $updated->consecutive_failure_count);
        $this->assertNotNull($updated->last_success_at);
        $this->assertSame(12, $updated->last_result_count);
    }

    public function test_failed_checks_keep_incrementing_the_counters(): void
    {
        $repository = $this->repository();
        $account = $this->account();

        $account = $repository->recordHealth($account, [
            'status' => PublicPulseSourceAccount::STATUS_RATE_LIMITED,
            'message' => 'Slow down',
        ]);
        $account = $repository->recordEngineFailure($account, PublicPulseSourceAccount::STATUS_RATE_LIMITED, 'Engine reported throttling.');

        $this->assertSame(2, $account->failure_count);
        $this->assertSame(2, $account->consecutive_failure_count);
    }
}
