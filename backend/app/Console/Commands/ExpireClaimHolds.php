<?php

namespace App\Console\Commands;

use App\Actions\Claims\ExpireClaimHolds as ExpireClaimHoldsAction;
use Illuminate\Console\Command;

/**
 * B10: scheduled every minute in routes/console.php.
 */
class ExpireClaimHolds extends Command
{
    protected $signature = 'pegay:expire-holds';

    protected $description = 'End claims whose hold ran out without a pickup: pending -> expired, accepted -> no_show (B10)';

    public function handle(ExpireClaimHoldsAction $expireHolds): int
    {
        $counts = $expireHolds->handle();

        $this->info("Expired {$counts['expired']} claim(s), marked {$counts['no_show']} no-show(s).");

        return self::SUCCESS;
    }
}
