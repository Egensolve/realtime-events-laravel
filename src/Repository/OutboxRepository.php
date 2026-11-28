<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Repository;

use Egensolve\Realtime\LaravelOutbox\Domain\ErrorCategory;
use Egensolve\Realtime\LaravelOutbox\Domain\OutboxStatus;
use Egensolve\Realtime\LaravelOutbox\Models\OutboxRecord;
use Egensolve\Realtime\LaravelOutbox\Support\OutboxTable;
use Illuminate\Database\Connection;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;





































final class OutboxRepository
{
    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    


    public function claimBatch(string $leaseOwner, int $batchSize, int $leaseSeconds, \DateTimeInterface $now): Collection
    {
        if ($batchSize < 1) {
            throw new \InvalidArgumentException('batchSize must be at least 1.');
        }
        if ($leaseSeconds < 1) {
            throw new \InvalidArgumentException('leaseSeconds must be at least 1.');
        }
        self::assertLeaseOwner($leaseOwner);

        $leaseUntil = (clone \DateTimeImmutable::createFromInterface($now))->modify("+{$leaseSeconds} seconds");

        $claimedIds = $this->connection->transaction(function () use ($leaseOwner, $batchSize, $now, $leaseUntil): array {
            $ids = $this->selectClaimableIds($batchSize, $now);
            if ($ids === []) {
                return [];
            }

            $this->connection->table(OutboxTable::resolve())
                ->whereIn('id', $ids)
                ->update([
                    'leased_by' => $leaseOwner,
                    'leased_until' => $leaseUntil,
                    'updated_at' => $now,
                ]);

            return $ids;
        });

        if ($claimedIds === []) {
            return new Collection();
        }

         
        $records = OutboxRecord::query()->whereIn('id', $claimedIds)->orderBy('next_attempt_at')->get();

        return $records;
    }

     
    private function selectClaimableIds(int $batchSize, \DateTimeInterface $now): array
    {
        $statuses = array_map(static fn (OutboxStatus $status): string => $status->value, OutboxStatus::claimable());
        $placeholders = implode(',', array_fill(0, \count($statuses), '?'));
        $driver = $this->connection->getDriverName();
        $locking = \in_array($driver, ['pgsql', 'mysql', 'mariadb'], true) ? ' FOR UPDATE SKIP LOCKED' : '';
         
         
         
        $table = OutboxTable::resolve();

        $sql = "SELECT id FROM {$table}
                WHERE status IN ({$placeholders})
                AND next_attempt_at <= ?
                AND (leased_until IS NULL OR leased_until <= ?)
                ORDER BY next_attempt_at ASC
                LIMIT ?{$locking}";

        $bindings = [...$statuses, $now, $now, $batchSize];

         
        $rows = $this->connection->select($sql, $bindings);

        return array_map(static fn (object $row): int => (int) $row->id, $rows);
    }

    public function markPublished(
        OutboxRecord $record,
        string $leaseOwner,
        \DateTimeInterface $publishedAt,
        \DateTimeInterface $transitionedAt,
    ): bool {
        return $this->transition($record, $leaseOwner, $transitionedAt, [
            'status' => OutboxStatus::Published->value,
            'published_at' => $publishedAt,
            'leased_by' => null,
            'leased_until' => null,
            'last_error_category' => null,
            'last_error_detail' => null,
        ]);
    }

    public function markRetryable(
        OutboxRecord $record,
        string $leaseOwner,
        ErrorCategory $category,
        \DateTimeInterface $nextAttemptAt,
        \DateTimeInterface $transitionedAt,
    ): bool {
        return $this->transition($record, $leaseOwner, $transitionedAt, [
            'status' => OutboxStatus::Retryable->value,
            'attempts' => $this->connection->raw('attempts + 1'),
            'next_attempt_at' => $nextAttemptAt,
            'leased_by' => null,
            'leased_until' => null,
            'last_error_category' => $category->value,
            'last_error_detail' => $category->storedDetail(),
        ]);
    }

    public function markDeadLettered(
        OutboxRecord $record,
        string $leaseOwner,
        ErrorCategory $category,
        \DateTimeInterface $transitionedAt,
    ): bool {
        return $this->transition($record, $leaseOwner, $transitionedAt, [
            'status' => OutboxStatus::DeadLettered->value,
            'attempts' => $this->connection->raw('attempts + 1'),
            'leased_by' => null,
            'leased_until' => null,
            'last_error_category' => $category->value,
            'last_error_detail' => $category->storedDetail(),
        ]);
    }

    public static function newLeaseOwner(): string
    {
        return (string) Str::uuid();
    }

     
    private function transition(
        OutboxRecord $record,
        string $leaseOwner,
        \DateTimeInterface $transitionedAt,
        array $values,
    ): bool {
        self::assertLeaseOwner($leaseOwner);

        $updated = $this->connection->table(OutboxTable::resolve())
            ->where('id', $record->id)
            ->where('leased_by', $leaseOwner)
            ->where('leased_until', '>', $transitionedAt)
            ->whereIn('status', array_map(
                static fn (OutboxStatus $status): string => $status->value,
                OutboxStatus::claimable(),
            ))
            ->update($values + ['updated_at' => $transitionedAt]);

        return $updated === 1;
    }

    private static function assertLeaseOwner(string $leaseOwner): void
    {
        if ($leaseOwner === '' || \strlen($leaseOwner) > 64) {
            throw new \InvalidArgumentException('leaseOwner must contain 1-64 bytes.');
        }
    }
}
