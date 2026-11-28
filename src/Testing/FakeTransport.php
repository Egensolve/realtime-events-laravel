<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Testing;

use Egensolve\Realtime\Contracts\Envelope;
use Egensolve\Realtime\LaravelOutbox\Contracts\Publisher;
use Egensolve\Realtime\LaravelOutbox\Contracts\PublishException;
use Egensolve\Realtime\LaravelOutbox\Contracts\PublishReceipt;
use Egensolve\Realtime\LaravelOutbox\Domain\ErrorCategory;







final class FakeTransport implements Publisher
{
     
    private array $calls = [];

     
    private array $scriptedFailures = [];

    




    public function failNextPublish(string $eventId, ErrorCategory $category, int $times = 1): void
    {
        $this->scriptedFailures[$eventId] = array_merge(
            $this->scriptedFailures[$eventId] ?? [],
            array_fill(0, $times, $category),
        );
    }

     
    public function publish(Envelope $envelope, array $channels): PublishReceipt
    {
        $this->calls[] = ['envelope' => $envelope, 'channels' => $channels];

        $queued = $this->scriptedFailures[$envelope->id] ?? [];
        if ($queued !== []) {
            $category = array_shift($queued);
            $this->scriptedFailures[$envelope->id] = $queued;

            throw new PublishException($category, \sprintf(
                'FakeTransport: scripted %s failure for event %s.',
                $category->value,
                $envelope->id,
            ));
        }

        return new PublishReceipt(new \DateTimeImmutable());
    }

     
    public function calls(): array
    {
        return $this->calls;
    }

    public function callCount(): int
    {
        return \count($this->calls);
    }

     
    public function publishedEventIds(): array
    {
        return array_map(static fn (array $call): string => $call['envelope']->id, $this->calls);
    }

    public function reset(): void
    {
        $this->calls = [];
        $this->scriptedFailures = [];
    }
}
