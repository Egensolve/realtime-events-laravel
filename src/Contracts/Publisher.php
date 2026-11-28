<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Contracts;

use Egensolve\Realtime\Contracts\Envelope;
















interface Publisher
{
    





    public function publish(Envelope $envelope, array $channels): PublishReceipt;
}
