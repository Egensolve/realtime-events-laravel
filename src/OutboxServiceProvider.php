<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox;

use Egensolve\Realtime\LaravelOutbox\Console\OutboxHealthCommand;
use Egensolve\Realtime\LaravelOutbox\Console\PruneOutboxCommand;
use Egensolve\Realtime\LaravelOutbox\Console\PublishOutboxCommand;
use Egensolve\Realtime\LaravelOutbox\Contracts\OutboxWorker;
use Egensolve\Realtime\LaravelOutbox\Contracts\Publisher;
use Egensolve\Realtime\LaravelOutbox\Health\OutboxHealthQuery;
use Egensolve\Realtime\LaravelOutbox\Metrics\FailOpenOutboxMetrics;
use Egensolve\Realtime\LaravelOutbox\Metrics\NullOutboxMetrics;
use Egensolve\Realtime\LaravelOutbox\Metrics\OutboxMetrics;
use Egensolve\Realtime\LaravelOutbox\Recorder\OutboxRecorder;
use Egensolve\Realtime\LaravelOutbox\Repository\OutboxRepository;
use Egensolve\Realtime\LaravelOutbox\Support\OutboxTable;
use Egensolve\Realtime\LaravelOutbox\Worker\OutboxPublisher;
use Illuminate\Contracts\Bus\Dispatcher as BusDispatcher;
use Illuminate\Support\ServiceProvider;

final class OutboxServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/realtime-outbox.php', 'realtime-outbox');

         
         
        OutboxTable::resolve();

         
         
         
         
         
        $this->app->singleton(NullOutboxMetrics::class);
        $this->app->bindIf(OutboxMetrics::class, static fn ($app): NullOutboxMetrics => $app->make(NullOutboxMetrics::class));
        $this->app->singleton(FailOpenOutboxMetrics::class, static fn ($app): FailOpenOutboxMetrics => new FailOpenOutboxMetrics(
            $app->make(OutboxMetrics::class),
        ));

        $this->app->singleton(OutboxRecorder::class, static fn ($app): OutboxRecorder => new OutboxRecorder(
            $app->make(BusDispatcher::class),
            (bool) $app->make('config')->get('realtime-outbox.dispatch_via_queue'),
            $app->make('config')->get('realtime-outbox.queue_connection'),
            (string) $app->make('config')->get('realtime-outbox.queue_name'),
        ));

        $this->app->singleton(OutboxRepository::class, static function ($app): OutboxRepository {
             
            $connectionName = $app->make('config')->get('realtime-outbox.connection');

            return new OutboxRepository($app->make('db')->connection($connectionName));
        });

        $this->app->singleton(OutboxHealthQuery::class, static function ($app): OutboxHealthQuery {
             
            $connectionName = $app->make('config')->get('realtime-outbox.connection');

            return new OutboxHealthQuery($app->make('db')->connection($connectionName));
        });

         
         
         
         
        $this->app->singleton(OutboxWorker::class, static function ($app): OutboxPublisher {
             
            $config = $app->make('config');

            return new OutboxPublisher(
                $app->make(OutboxRepository::class),
                $app->make(Publisher::class),
                (int) $config->get('realtime-outbox.batch_size'),
                (int) $config->get('realtime-outbox.lease_seconds'),
                (int) $config->get('realtime-outbox.backoff.base_seconds'),
                (int) $config->get('realtime-outbox.backoff.cap_seconds'),
                (int) $config->get('realtime-outbox.max_attempts'),
                $app->make(FailOpenOutboxMetrics::class),
            );
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/realtime-outbox.php' => config_path('realtime-outbox.php'),
            ], 'realtime-outbox-config');

             
             
             
             
             
             
            $this->publishes([
                __DIR__ . '/../database/migrations' => database_path('migrations'),
            ], 'realtime-outbox-migrations');

            $this->commands([
                PublishOutboxCommand::class,
                OutboxHealthCommand::class,
                PruneOutboxCommand::class,
            ]);
        }
    }
}
