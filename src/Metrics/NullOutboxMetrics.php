<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Metrics;

use Egensolve\Realtime\LaravelOutbox\Domain\ErrorCategory;
use Egensolve\Realtime\LaravelOutbox\Domain\OutboxStatus;










final class NullOutboxMetrics implements OutboxMetrics
{
    public function recordBacklog(OutboxStatus $status, int $count): void
    {
    }

    public function recordOldestPendingAge(?int $ageSeconds): void
    {
    }

    public function recordQueueOutcome(QueueOutcome $outcome): void
    {
    }

    public function recordRetry(ErrorCategory $category): void
    {
    }

    public function recordDeadLetter(ErrorCategory $category): void
    {
    }

    public function recordRecoveredPublication(): void
    {
    }

    public function recordPruneRun(PruneOutcome $outcome, int $deletedCount): void
    {
    }
}
