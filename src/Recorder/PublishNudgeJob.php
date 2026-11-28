<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Recorder;

use Egensolve\Realtime\LaravelOutbox\Contracts\OutboxWorker;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;










final class PublishNudgeJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function handle(OutboxWorker $worker): void
    {
        $worker->runBatch();
    }
}
