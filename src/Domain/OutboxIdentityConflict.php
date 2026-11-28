<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Domain;

final class OutboxIdentityConflict extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('The event ID is already recorded with different immutable content.');
    }
}
