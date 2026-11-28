<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Console;

use Egensolve\Realtime\LaravelOutbox\Domain\OutboxStatus;
use Egensolve\Realtime\LaravelOutbox\Health\OutboxHealthQuery;
use Egensolve\Realtime\LaravelOutbox\Metrics\FailOpenOutboxMetrics;
use Illuminate\Console\Command;







final class OutboxHealthCommand extends Command
{
    protected $signature = 'realtime:outbox:health
        {--max-oldest-pending-seconds= : Exit non-zero if the oldest pending/retryable record is older than this.}';

    protected $description = 'Report realtime outbox record counts by status and the oldest pending age.';

    public function handle(OutboxHealthQuery $query, FailOpenOutboxMetrics $metrics): int
    {
        $snapshot = $query->snapshot(now());

         
         
         
         
        foreach (OutboxStatus::cases() as $status) {
            $metrics->recordBacklog($status, $snapshot->countFor($status));
        }

        $metrics->recordOldestPendingAge($snapshot->oldestPendingAgeSeconds);

        $this->table(
            ['Status', 'Count'],
            array_map(
                static fn (OutboxStatus $status): array => [$status->value, $snapshot->countFor($status)],
                OutboxStatus::cases(),
            ),
        );

        $this->info(
            $snapshot->oldestPendingAgeSeconds === null
                ? 'Oldest pending/retryable age: none pending.'
                : "Oldest pending/retryable age: {$snapshot->oldestPendingAgeSeconds}s.",
        );

        $threshold = $this->option('max-oldest-pending-seconds');
        $maxOldestPendingSeconds = $threshold === null ? null : (int) $threshold;

        if (!$snapshot->isBacklogHealthy($maxOldestPendingSeconds)) {
            $this->error("Oldest pending/retryable record ({$snapshot->oldestPendingAgeSeconds}s) exceeds the {$maxOldestPendingSeconds}s threshold.");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
