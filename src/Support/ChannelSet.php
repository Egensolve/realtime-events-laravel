<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Support;

use Egensolve\Realtime\Contracts\Channel\ChannelParser;
use Egensolve\Realtime\LaravelOutbox\Domain\InvalidChannelSet;

final class ChannelSet
{
    public const MAX_CHANNELS = 16;

    




    public static function canonicalize(array $channels): array
    {
        if (!array_is_list($channels) || $channels === [] || \count($channels) > self::MAX_CHANNELS) {
            throw InvalidChannelSet::count();
        }

         
        $canonical = [];
        foreach ($channels as $channel) {
            if (!\is_string($channel)) {
                throw InvalidChannelSet::shape();
            }

            $canonical[ChannelParser::parse($channel)->toString()] = true;
        }

        \ksort($canonical, SORT_STRING);

        return \array_keys($canonical);
    }
}
