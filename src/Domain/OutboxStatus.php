<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Domain;








enum OutboxStatus: string
{
     
    case Pending = 'pending';

     
    case Retryable = 'retryable';

     
    case Published = 'published';

     
    case DeadLettered = 'dead_lettered';

    public function isTerminal(): bool
    {
        return $this === self::Published || $this === self::DeadLettered;
    }

     
    public static function claimable(): array
    {
        return [self::Pending, self::Retryable];
    }
}
