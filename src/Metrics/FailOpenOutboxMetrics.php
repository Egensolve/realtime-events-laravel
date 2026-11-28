<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Metrics;

use Egensolve\Realtime\LaravelOutbox\Domain\ErrorCategory;
use Egensolve\Realtime\LaravelOutbox\Domain\OutboxStatus;
use Throwable;
















final class FailOpenOutboxMetrics implements OutboxMetrics
{
    public function __construct(private readonly OutboxMetrics $delegate)
    {
    }

    public function recordBacklog(OutboxStatus $status, int $count): void
    {
        $this->guard(fn () => $this->delegate->recordBacklog($status, $count));
    }

    public function recordOldestPendingAge(?int $ageSeconds): void
    {
        $this->guard(fn () => $this->delegate->recordOldestPendingAge($ageSeconds));
    }

    public function recordQueueOutcome(QueueOutcome $outcome): void
    {
        $this->guard(fn () => $this->delegate->recordQueueOutcome($outcome));
    }

    public function recordRetry(ErrorCategory $category): void
    {
        $this->guard(fn () => $this->delegate->recordRetry($category));
    }

    public function recordDeadLetter(ErrorCategory $category): void
    {
        $this->guard(fn () => $this->delegate->recordDeadLetter($category));
    }

    public function recordRecoveredPublication(): void
    {
        $this->guard(fn () => $this->delegate->recordRecoveredPublication());
    }

    public function recordPruneRun(PruneOutcome $outcome, int $deletedCount): void
    {
        $this->guard(fn () => $this->delegate->recordPruneRun($outcome, $deletedCount));
    }

    private function guard(\Closure $operation): void
    {
        try {
            $operation();
        } catch (Throwable) {
            error_log('[ers-outbox][metrics] observation dropped.');
        }
    }
}
