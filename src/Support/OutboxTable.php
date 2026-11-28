<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Support;




















final class OutboxTable
{
    public const DEFAULT = 'ers_realtime_outbox';

    



    private const MAX_LENGTH = 63;

    public static function resolve(): string
    {
         
        $configured = config('realtime-outbox.table', self::DEFAULT);
        $table = \is_string($configured) && $configured !== '' ? $configured : self::DEFAULT;

        return self::validate($table);
    }

    public static function validate(string $table): string
    {
        if (\strlen($table) > self::MAX_LENGTH || preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/', $table) !== 1) {
            throw new \InvalidArgumentException(
                "Invalid realtime-outbox.table value \"{$table}\": must start with a letter or "
                . 'underscore, contain only letters, digits, and underscores, and be at most '
                . self::MAX_LENGTH . ' characters.',
            );
        }

        return $table;
    }
}
