<?php

namespace App\Console\Commands;

use App\Actions\Notifications\NotifyPriorityWindows as NotifyPriorityWindowsAction;
use Illuminate\Console\Command;

/**
 * A13 (Dev A): scheduled every minute in routes/console.php, below Dev B's B10 commands.
 */
class NotifyPriorityWindows extends Command
{
    protected $signature = 'pegay:notify-priority-windows';

    protected $description = 'Warn partners before a partners-only window closes, and tell vendors when one ended unclaimed (A13)';

    public function handle(NotifyPriorityWindowsAction $notifyPriorityWindows): int
    {
        ['closing' => $closing, 'ended' => $ended] = $notifyPriorityWindows->handle();

        $this->info("Announced {$closing} closing window(s) and {$ended} ended window(s).");

        return self::SUCCESS;
    }
}
