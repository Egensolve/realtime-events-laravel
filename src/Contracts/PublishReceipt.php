<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Contracts;






final class PublishReceipt
{
    public function __construct(
        public readonly \DateTimeImmutable $acceptedAt,
    ) {
    }
}
