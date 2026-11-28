<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Metrics;







enum PruneOutcome: string
{
     
    case Pruned = 'pruned';

     
    case NothingToPrune = 'nothing_to_prune';

     
    case Failed = 'failed';
}
