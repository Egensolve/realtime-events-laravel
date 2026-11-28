<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Metrics;

use BackedEnum;
use Egensolve\Realtime\LaravelOutbox\Domain\ErrorCategory;
use Egensolve\Realtime\LaravelOutbox\Domain\OutboxStatus;










final class OutboxMetricCatalog
{
    


    public static function all(): array
    {
        return [
            OutboxMetricName::OutboxRecords->value => ['type' => 'gauge', 'label_enum' => OutboxStatus::class],
            OutboxMetricName::OutboxOldestPendingAgeSeconds->value => ['type' => 'gauge', 'label_enum' => null],
            OutboxMetricName::OutboxRetries->value => ['type' => 'counter', 'label_enum' => ErrorCategory::class],
            OutboxMetricName::OutboxDeadLettered->value => ['type' => 'counter', 'label_enum' => ErrorCategory::class],
            OutboxMetricName::OutboxRecovered->value => ['type' => 'counter', 'label_enum' => null],
            OutboxMetricName::OutboxPruneRuns->value => ['type' => 'counter', 'label_enum' => PruneOutcome::class],
            OutboxMetricName::OutboxPrunedRecords->value => ['type' => 'counter', 'label_enum' => null],
            OutboxMetricName::OutboxQueueOutcomes->value => ['type' => 'counter', 'label_enum' => QueueOutcome::class],
        ];
    }

    




    public static function labelValuesFor(OutboxMetricName $name): array
    {
        $labelEnum = self::all()[$name->value]['label_enum'];

        if ($labelEnum === null) {
            return [];
        }

        return array_map(
            static fn (BackedEnum $case): string => (string) $case->value,
            $labelEnum::cases(),
        );
    }

     
    public static function maxSeries(): int
    {
        $total = 0;

        foreach (OutboxMetricName::cases() as $name) {
            $total += max(1, count(self::labelValuesFor($name)));
        }

        return $total;
    }
}
