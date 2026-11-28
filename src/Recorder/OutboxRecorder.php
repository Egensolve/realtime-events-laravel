<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Recorder;

use Egensolve\Realtime\Contracts\Envelope;
use Egensolve\Realtime\Contracts\ValidationError;
use Egensolve\Realtime\LaravelOutbox\Domain\OutboxIdentityConflict;
use Egensolve\Realtime\LaravelOutbox\Domain\OutboxStatus;
use Egensolve\Realtime\LaravelOutbox\Models\OutboxRecord;
use Egensolve\Realtime\LaravelOutbox\Support\ChannelSet;
use Egensolve\Realtime\LaravelOutbox\Support\EnvelopeSerializer;
use Illuminate\Contracts\Bus\Dispatcher as BusDispatcher;
use Illuminate\Database\QueryException;



















final class OutboxRecorder
{
    public function __construct(
        private readonly BusDispatcher $bus,
        private readonly bool $dispatchViaQueue,
        private readonly ?string $queueConnection,
        private readonly string $queueName,
    ) {
    }

    











    public function record(Envelope $envelope, array $channels): OutboxRecord
    {
        $json = EnvelopeSerializer::toJson($envelope);
         
         
         
         
        EnvelopeSerializer::fromJson($json);

        $channels = ChannelSet::canonicalize($channels);

        $now = now();

        return $this->insertOrReturnExisting($envelope, $channels, $json, $now);
    }

    












    public function recordAfterCommit(Envelope $envelope, array $channels): OutboxRecord
    {
        $record = $this->record($envelope, $channels);

        if ($this->dispatchViaQueue) {
            $this->bus->dispatch(
                (new PublishNudgeJob())
                    ->onConnection($this->queueConnection)
                    ->onQueue($this->queueName)
                    ->afterCommit(),
            );
        }

        return $record;
    }

     
    private function insertOrReturnExisting(Envelope $envelope, array $channels, string $json, \DateTimeInterface $now): OutboxRecord
    {
        $identityFingerprint = EnvelopeSerializer::identityFingerprint($envelope, $channels);
        $insert = static fn (): OutboxRecord => OutboxRecord::query()->create([
            'event_id' => $envelope->id,
            'kind' => $envelope->kind->value,
            'domain' => $envelope->domain,
            'type' => $envelope->type,
            'tenant' => $envelope->tenant,
            'channels' => $channels,
            'envelope' => json_decode($json, associative: true, flags: JSON_THROW_ON_ERROR),
            'payload_fingerprint' => $identityFingerprint,
            'status' => OutboxStatus::Pending,
            'attempts' => 0,
            'next_attempt_at' => $now,
        ]);
        $connection = (new OutboxRecord())->getConnection();

        try {
             
             
             
            return $connection->transactionLevel() > 0 ? $connection->transaction($insert) : $insert();
        } catch (QueryException $e) {
            if (!self::isUniqueConstraintViolation($e)) {
                throw $e;
            }

             
            $existing = OutboxRecord::query()->where('event_id', $envelope->id)->firstOrFail();

            $storedEnvelope = EnvelopeSerializer::fromJson((string) json_encode(
                $existing->envelope->getArrayCopy(),
                JSON_THROW_ON_ERROR,
            ));
            $storedChannels = ChannelSet::canonicalize($existing->channels->getArrayCopy());
            $storedIdentity = EnvelopeSerializer::identityFingerprint($storedEnvelope, $storedChannels);
            if (!hash_equals($storedIdentity, $identityFingerprint)) {
                throw new OutboxIdentityConflict();
            }

            return $existing;
        }
    }

    
















    private static function isUniqueConstraintViolation(QueryException $e): bool
    {
        if ($e instanceof \Illuminate\Database\UniqueConstraintViolationException) {
            return true;
        }

        [$sqlState, $driverCode] = [$e->errorInfo[0] ?? null, $e->errorInfo[1] ?? null];

        return match (true) {
            $sqlState === '23505' => true,  
            $sqlState === '23000' && $driverCode === 1062 => true,  
            $sqlState === '23000' && $driverCode === 19 => true,  
            default => false,
        };
    }
}
