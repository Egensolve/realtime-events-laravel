<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Metrics;







enum QueueOutcome: string
{
     
    case Published = 'published';

     
    case Retried = 'retried';

     
    case DeadLettered = 'dead_lettered';
}
