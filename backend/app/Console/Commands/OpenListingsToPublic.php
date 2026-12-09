<?php

namespace App\Console\Commands;

use App\Actions\Listings\OpenListingsToPublic as OpenListingsToPublicAction;
use Illuminate\Console\Command;

/**
 * B10: scheduled every minute in routes/console.php.
 */
class OpenListingsToPublic extends Command
{
    protected $signature = 'pegay:open-to-public';

    protected $description = 'Open listings whose partners-only window has ended to everyone (B10)';

    public function handle(OpenListingsToPublicAction $openListings): int
    {
        $this->info("Opened {$openListings->handle()} listing(s) to the public.");

        return self::SUCCESS;
    }
}
