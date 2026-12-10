<?php

namespace App\Console\Commands;

use App\Actions\Notifications\SendWeeklySummaries as SendWeeklySummariesAction;
use Illuminate\Console\Command;

/**
 * A13 (Dev A): scheduled weekly in routes/console.php (Mondays, 8:00 Manila time).
 */
class SendWeeklySummaries extends Command
{
    protected $signature = 'pegay:send-weekly-summaries';

    protected $description = 'Send the weekly redirected-meals summary to claimers and vendors (A13)';

    public function handle(SendWeeklySummariesAction $sendWeeklySummaries): int
    {
        ['claimers' => $claimers, 'vendors' => $vendors] = $sendWeeklySummaries->handle();

        $this->info("Sent {$claimers} claimer summary(ies) and {$vendors} vendor summary(ies).");

        return self::SUCCESS;
    }
}
