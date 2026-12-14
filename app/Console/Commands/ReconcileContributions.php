<?php

namespace App\Console\Commands;

use App\Services\Web\AspirantFundingService;
use Illuminate\Console\Command;

/**
 * Settles contributions whose OneKitty callback never arrived, by asking
 * the OneKitty Developer API (needs ONEKITTY_SECRET_KEY).
 */
class ReconcileContributions extends Command
{
    protected $signature = 'funding:reconcile {--limit=50}';

    protected $description = 'Check pending aspirant contributions with OneKitty';

    public function handle(AspirantFundingService $funding): int
    {
        $settled = $funding->reconcilePending((int) $this->option('limit'));
        $this->info("Settled {$settled} contribution(s).");

        return self::SUCCESS;
    }
}
