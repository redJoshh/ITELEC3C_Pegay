<?php

namespace App\Console\Commands;

use App\Actions\Listings\ExpireListings as ExpireListingsAction;
use Illuminate\Console\Command;

/**
 * B10: scheduled every minute in routes/console.php.
 */
class ExpireListings extends Command
{
    protected $signature = 'pegay:expire-listings';

    protected $description = 'Expire listings whose pickup window ended with nobody holding them (B10)';

    public function handle(ExpireListingsAction $expireListings): int
    {
        $this->info("Expired {$expireListings->handle()} listing(s).");

        return self::SUCCESS;
    }
}
