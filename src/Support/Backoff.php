<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Support;








final class Backoff
{
    





    public static function nextAttemptAt(
        int $attempts,
        int $baseSeconds,
        int $capSeconds,
        \DateTimeInterface $now,
        ?callable $randomSource = null,
    ): \DateTimeImmutable {
        $randomSource ??= static fn (int $max): int => random_int(0, $max);

        $maxDelay = min($capSeconds, $baseSeconds * (2 ** min($attempts, 30)));
        $jitteredDelay = $randomSource($maxDelay);

        return \DateTimeImmutable::createFromInterface($now)->modify("+{$jitteredDelay} seconds");
    }
}
