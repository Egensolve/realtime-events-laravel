<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Support;

use Egensolve\Realtime\Contracts\Envelope;
use Egensolve\Realtime\Contracts\EnvelopeValidator;








final class EnvelopeSerializer
{
    








    public static function toArray(Envelope $envelope): array
    {
        $data = [
            'version' => $envelope->version,
            'id' => $envelope->id,
            'kind' => $envelope->kind->value,
            'domain' => $envelope->domain,
            'type' => $envelope->type,
            'tenant' => $envelope->tenant,
            'occurred_at' => $envelope->occurredAt->format('Y-m-d\TH:i:s.v\Z'),
        ];

        if ($envelope->subject !== null) {
            $data['subject'] = [
                'type' => $envelope->subject->type,
                'id' => $envelope->subject->id,
            ];
        }

        if ($envelope->recovery !== null) {
            $data['recovery'] = [
                'scope' => $envelope->recovery->scope,
                'cursor' => $envelope->recovery->cursor,
            ];
        }

        if ($envelope->expiresAt !== null) {
            $data['expires_at'] = $envelope->expiresAt->format('Y-m-d\TH:i:s.v\Z');
        }

        $data['payload'] = $envelope->payload;

        return $data;
    }

    public static function toJson(Envelope $envelope): string
    {
        return json_encode(self::toArray($envelope), JSON_THROW_ON_ERROR);
    }

    public static function toCanonicalJson(Envelope $envelope): string
    {
        return json_encode(self::canonicalize(self::toArray($envelope)), JSON_THROW_ON_ERROR);
    }

    








    public static function fromJson(string $json): Envelope
    {
        return EnvelopeValidator::parse($json);
    }

    






    public static function fingerprint(Envelope $envelope): string
    {
        return hash('sha256', self::toCanonicalJson($envelope));
    }

     
    public static function identityFingerprint(Envelope $envelope, array $channels): string
    {
        return hash('sha256', (string) json_encode([
            'envelope' => self::canonicalize(self::toArray($envelope)),
            'channels' => ChannelSet::canonicalize($channels),
        ], JSON_THROW_ON_ERROR));
    }

    private static function canonicalize(mixed $value): mixed
    {
        if (!\is_array($value)) {
            return $value;
        }

        if (array_is_list($value)) {
            return array_map(self::canonicalize(...), $value);
        }

        \ksort($value, SORT_STRING);
        foreach ($value as $key => $nested) {
            $value[$key] = self::canonicalize($nested);
        }

        return $value;
    }
}
