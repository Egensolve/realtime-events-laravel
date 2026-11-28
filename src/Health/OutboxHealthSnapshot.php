<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Health;

use Egensolve\Realtime\LaravelOutbox\Domain\OutboxStatus;







final class OutboxHealthSnapshot
{
     
    public function __construct(
        public readonly array $countsByStatus,
        public readonly ?int $oldestPendingAgeSeconds,
    ) {
    }

    public function countFor(OutboxStatus $status): int
    {
        return $this->countsByStatus[$status->value] ?? 0;
    }

    public function isBacklogHealthy(?int $maxOldestPendingSeconds): bool
    {
        if ($maxOldestPendingSeconds === null || $this->oldestPendingAgeSeconds === null) {
            return true;
        }

        return $this->oldestPendingAgeSeconds <= $maxOldestPendingSeconds;
    }
}
