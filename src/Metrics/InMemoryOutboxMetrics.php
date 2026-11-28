<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Metrics;

use Egensolve\Realtime\LaravelOutbox\Domain\ErrorCategory;
use Egensolve\Realtime\LaravelOutbox\Domain\OutboxStatus;










final class InMemoryOutboxMetrics implements OutboxMetrics
{
     
    private array $backlog = [];

    private ?int $oldestPendingAgeSeconds = null;

     
    private array $queueOutcomes = [];

     
    private array $retries = [];

     
    private array $deadLetters = [];

    private int $recovered = 0;

     
    private array $pruneRuns = [];

    private int $prunedRecords = 0;

    public function recordBacklog(OutboxStatus $status, int $count): void
    {
        $this->backlog[$status->value] = $count;
    }

    public function recordOldestPendingAge(?int $ageSeconds): void
    {
        $this->oldestPendingAgeSeconds = $ageSeconds;
    }

    public function recordQueueOutcome(QueueOutcome $outcome): void
    {
        $this->queueOutcomes[$outcome->value] = ($this->queueOutcomes[$outcome->value] ?? 0) + 1;
    }

    public function recordRetry(ErrorCategory $category): void
    {
        $this->retries[$category->value] = ($this->retries[$category->value] ?? 0) + 1;
    }

    public function recordDeadLetter(ErrorCategory $category): void
    {
        $this->deadLetters[$category->value] = ($this->deadLetters[$category->value] ?? 0) + 1;
    }

    public function recordRecoveredPublication(): void
    {
        $this->recovered++;
    }

    public function recordPruneRun(PruneOutcome $outcome, int $deletedCount): void
    {
        $this->pruneRuns[$outcome->value] = ($this->pruneRuns[$outcome->value] ?? 0) + 1;
        $this->prunedRecords += max(0, $deletedCount);
    }

    





    public function snapshot(): array
    {
        return [
            OutboxMetricName::OutboxRecords->value => $this->backlog,
            OutboxMetricName::OutboxOldestPendingAgeSeconds->value => $this->oldestPendingAgeSeconds,
            OutboxMetricName::OutboxQueueOutcomes->value => $this->queueOutcomes,
            OutboxMetricName::OutboxRetries->value => $this->retries,
            OutboxMetricName::OutboxDeadLettered->value => $this->deadLetters,
            OutboxMetricName::OutboxRecovered->value => $this->recovered,
            OutboxMetricName::OutboxPruneRuns->value => $this->pruneRuns,
            OutboxMetricName::OutboxPrunedRecords->value => $this->prunedRecords,
        ];
    }
}
