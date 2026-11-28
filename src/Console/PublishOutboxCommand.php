<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Console;

use Egensolve\Realtime\LaravelOutbox\Contracts\OutboxWorker;
use Illuminate\Console\Command;









final class PublishOutboxCommand extends Command
{
    protected $signature = 'realtime:outbox:publish
        {--batches=1 : How many batches to claim and attempt in this run.}';

    protected $description = 'Claim and attempt to publish pending realtime outbox records.';

    public function handle(OutboxWorker $worker): int
    {
        $batches = max(1, (int) $this->option('batches'));
        $totalAttempted = 0;

        for ($i = 0; $i < $batches; ++$i) {
            $attempted = $worker->runBatch();
            $totalAttempted += $attempted;

            if ($attempted === 0) {
                break;
            }
        }

        $this->info("Attempted {$totalAttempted} outbox record(s).");

        return self::SUCCESS;
    }
}
