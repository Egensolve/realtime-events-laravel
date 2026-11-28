<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Worker;

use Egensolve\Realtime\Contracts\ValidationError;
use Egensolve\Realtime\LaravelOutbox\Contracts\OutboxWorker;
use Egensolve\Realtime\LaravelOutbox\Contracts\Publisher;
use Egensolve\Realtime\LaravelOutbox\Contracts\PublishException;
use Egensolve\Realtime\LaravelOutbox\Domain\ErrorCategory;
use Egensolve\Realtime\LaravelOutbox\Domain\InvalidChannelSet;
use Egensolve\Realtime\LaravelOutbox\Metrics\NullOutboxMetrics;
use Egensolve\Realtime\LaravelOutbox\Metrics\OutboxMetrics;
use Egensolve\Realtime\LaravelOutbox\Metrics\QueueOutcome;
use Egensolve\Realtime\LaravelOutbox\Models\OutboxRecord;
use Egensolve\Realtime\LaravelOutbox\Repository\OutboxRepository;
use Egensolve\Realtime\LaravelOutbox\Support\Backoff;
use Egensolve\Realtime\LaravelOutbox\Support\ChannelSet;
use Egensolve\Realtime\LaravelOutbox\Support\EnvelopeSerializer;





















final class OutboxPublisher implements OutboxWorker
{
    private readonly OutboxMetrics $metrics;

    











    public function __construct(
        private readonly OutboxRepository $repository,
        private readonly Publisher $transport,
        private readonly int $batchSize,
        private readonly int $leaseSeconds,
        private readonly int $backoffBaseSeconds,
        private readonly int $backoffCapSeconds,
        private readonly int $maxAttempts,
        ?OutboxMetrics $metrics = null,
    ) {
        $this->metrics = $metrics ?? new NullOutboxMetrics();
    }

    public function runBatch(): int
    {
        $now = now();
        $leaseOwner = OutboxRepository::newLeaseOwner();
        $records = $this->repository->claimBatch($leaseOwner, $this->batchSize, $this->leaseSeconds, $now);

        foreach ($records as $record) {
            $this->attempt($record, $leaseOwner);
        }

        return $records->count();
    }

    private function attempt(OutboxRecord $record, string $leaseOwner): void
    {
        try {
            $envelope = EnvelopeSerializer::fromJson((string) json_encode($record->envelope->getArrayCopy(), JSON_THROW_ON_ERROR));
            $channels = ChannelSet::canonicalize($record->channels->getArrayCopy());

            $receipt = $this->transport->publish($envelope, $channels);

            if (!$this->repository->markPublished($record, $leaseOwner, $receipt->acceptedAt, now())) {
                return;
            }

            $this->metrics->recordQueueOutcome(QueueOutcome::Published);

             
             
             
             
            if ($record->attempts > 0) {
                $this->metrics->recordRecoveredPublication();
            }
        } catch (PublishException $e) {
            $this->handleFailure($record, $leaseOwner, $e->category());
        } catch (ValidationError|InvalidChannelSet) {
             
             
            $this->handleFailure($record, $leaseOwner, ErrorCategory::PermanentValidation);
        } catch (\Throwable) {
             
             
             
             
            $this->handleFailure($record, $leaseOwner, ErrorCategory::TransientUnknown);
        }
    }

    private function handleFailure(OutboxRecord $record, string $leaseOwner, ErrorCategory $category): void
    {
        $nextAttemptNumber = $record->attempts + 1;
        $transitionedAt = now();

        if (!$category->isTransient() || $nextAttemptNumber >= $this->maxAttempts) {
            if (!$this->repository->markDeadLettered($record, $leaseOwner, $category, $transitionedAt)) {
                return;
            }

            $this->metrics->recordDeadLetter($category);
            $this->metrics->recordQueueOutcome(QueueOutcome::DeadLettered);

            return;
        }

        $nextAttemptAt = Backoff::nextAttemptAt(
            $record->attempts,
            $this->backoffBaseSeconds,
            $this->backoffCapSeconds,
            $transitionedAt,
        );

        if (!$this->repository->markRetryable($record, $leaseOwner, $category, $nextAttemptAt, $transitionedAt)) {
            return;
        }

        $this->metrics->recordRetry($category);
        $this->metrics->recordQueueOutcome(QueueOutcome::Retried);
    }

}
