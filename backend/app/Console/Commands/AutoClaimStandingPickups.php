<?php

namespace App\Console\Commands;

use App\Actions\Claims\AutoClaimStandingPickups as AutoClaimStandingPickupsAction;
use Illuminate\Console\Command;

/**
 * B9: scheduled every minute in routes/console.php.
 */
class AutoClaimStandingPickups extends Command
{
    protected $signature = 'pegay:auto-claim-standing';

    protected $description = 'Claim live listings for partner charities whose standing pickup matches (B9)';

    public function handle(AutoClaimStandingPickupsAction $sweep): int
    {
        $count = $sweep->handle();

        $this->info("Auto-claimed {$count} listing(s).");

        return self::SUCCESS;
    }
}
