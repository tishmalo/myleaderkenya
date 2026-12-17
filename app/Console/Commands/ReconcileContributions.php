<?php

namespace App\Console\Commands;

use App\Services\Web\AspirantFundingService;
use Illuminate\Console\Command;

/**
 * Marks contributions that never received a OneKitty callback as failed
 * after a day, so they stop showing as pending. OneKitty is not called; a
 * late success callback still records the payment.
 */
class ReconcileContributions extends Command
{
    protected $signature = 'funding:reconcile {--hours=24 : How long a contribution may wait for its callback}';

    protected $description = 'Close aspirant contributions that never received a OneKitty callback';

    public function handle(AspirantFundingService $funding): int
    {
        $expired = $funding->expireStalePending(max(1, (int) $this->option('hours')));
        $this->info("Closed {$expired} contribution(s) with no callback.");

        return self::SUCCESS;
    }
}
