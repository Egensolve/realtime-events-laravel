<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Contracts;









interface OutboxWorker
{
     
    public function runBatch(): int;
}
