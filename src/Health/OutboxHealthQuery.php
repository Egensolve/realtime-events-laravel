<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Health;

use Egensolve\Realtime\LaravelOutbox\Domain\OutboxStatus;
use Egensolve\Realtime\LaravelOutbox\Support\OutboxTable;
use Illuminate\Database\Connection;

final class OutboxHealthQuery
{
    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    public function snapshot(\DateTimeInterface $now): OutboxHealthSnapshot
    {
        $table = OutboxTable::resolve();

         
        $rows = $this->connection->table($table)
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->get()
            ->all();

        $counts = [];
        foreach (OutboxStatus::cases() as $status) {
            $counts[$status->value] = 0;
        }
        foreach ($rows as $row) {
            $counts[$row->status] = (int) $row->aggregate;
        }

        $oldestCreatedAt = $this->connection->table($table)
            ->whereIn('status', array_map(static fn (OutboxStatus $s): string => $s->value, OutboxStatus::claimable()))
            ->min('created_at');

        $oldestPendingAgeSeconds = null;
        if ($oldestCreatedAt !== null) {
            $oldestPendingAgeSeconds = max(0, $now->getTimestamp() - (new \DateTimeImmutable((string) $oldestCreatedAt))->getTimestamp());
        }

        return new OutboxHealthSnapshot($counts, $oldestPendingAgeSeconds);
    }
}
