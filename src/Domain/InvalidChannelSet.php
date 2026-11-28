<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Domain;

final class InvalidChannelSet extends \InvalidArgumentException
{
    public static function count(): self
    {
        return new self('Outbox channels must contain between 1 and 16 entries.');
    }

    public static function shape(): self
    {
        return new self('Outbox channels must be a list of protocol channel names.');
    }
}
