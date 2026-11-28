<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Metrics;



















enum OutboxMetricName: string
{
     
    case OutboxRecords = 'outbox_records';

    




    case OutboxOldestPendingAgeSeconds = 'outbox_oldest_pending_age_seconds';

    




    case OutboxRetries = 'outbox_retries';

     
    case OutboxDeadLettered = 'outbox_dead_lettered';

    





    case OutboxRecovered = 'outbox_recovered';

     
    case OutboxPruneRuns = 'outbox_prune_runs';

     
    case OutboxPrunedRecords = 'outbox_pruned_records';

    




    case OutboxQueueOutcomes = 'outbox_queue_outcomes';
}
