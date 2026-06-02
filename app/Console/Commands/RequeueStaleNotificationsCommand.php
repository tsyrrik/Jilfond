<?php

namespace App\Console\Commands;

use App\Services\Notifications\NotificationService;
use Illuminate\Console\Command;

class RequeueStaleNotificationsCommand extends Command
{
    protected $signature = 'notifications:requeue-stale
        {--older-than=10 : Requeue processing notifications older than this many minutes}
        {--limit=100 : Maximum number of notifications to requeue in one run}';

    protected $description = 'Requeue stale processing notifications for delivery reconciliation.';

    public function handle(NotificationService $notifications): int
    {
        $olderThan = $this->positiveIntegerOption('older-than');
        $limit = $this->positiveIntegerOption('limit');

        $requeued = $notifications->requeueStaleProcessing($olderThan, $limit);

        $this->info("Requeued {$requeued} stale notification(s).");

        return self::SUCCESS;
    }

    private function positiveIntegerOption(string $name): int
    {
        $value = filter_var($this->option($name), FILTER_VALIDATE_INT);

        if ($value === false || $value < 1) {
            $this->fail("Option [{$name}] must be a positive integer.");
        }

        return $value;
    }
}
