<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Console;

use Egensolve\Realtime\LaravelOutbox\Domain\OutboxStatus;
use Egensolve\Realtime\LaravelOutbox\Metrics\FailOpenOutboxMetrics;
use Egensolve\Realtime\LaravelOutbox\Metrics\PruneOutcome;
use Egensolve\Realtime\LaravelOutbox\Support\OutboxTable;
use Illuminate\Console\Command;
use Illuminate\Database\DatabaseManager;
use Throwable;








final class PruneOutboxCommand extends Command
{
    protected $signature = 'realtime:outbox:prune
        {--hours= : Override config(\'realtime-outbox.prune_published_after_hours\').}';

    protected $description = 'Delete published realtime outbox records older than the retention window.';

    public function handle(DatabaseManager $db, FailOpenOutboxMetrics $metrics): int
    {
         
        $connectionName = config('realtime-outbox.connection');
        $connection = $db->connection($connectionName);

        $hoursOption = $this->option('hours');
        $hours = $hoursOption !== null
            ? (int) $hoursOption
            : (int) config('realtime-outbox.prune_published_after_hours');

        $cutoff = now()->subHours($hours);

        try {
            $deleted = $connection->table(OutboxTable::resolve())
                ->where('status', OutboxStatus::Published->value)
                ->where('published_at', '<', $cutoff)
                ->delete();
        } catch (Throwable) {
             
             
             
            $metrics->recordPruneRun(PruneOutcome::Failed, 0);
            $this->error('Pruning failed; database operation did not complete.');

            return self::FAILURE;
        }

        $metrics->recordPruneRun(
            $deleted > 0 ? PruneOutcome::Pruned : PruneOutcome::NothingToPrune,
            $deleted,
        );

        $this->info("Pruned {$deleted} published outbox record(s) older than {$hours}h.");

        return self::SUCCESS;
    }
}
