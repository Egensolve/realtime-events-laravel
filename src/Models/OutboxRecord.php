<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Models;

use Egensolve\Realtime\LaravelOutbox\Domain\ErrorCategory;
use Egensolve\Realtime\LaravelOutbox\Domain\OutboxStatus;
use Egensolve\Realtime\LaravelOutbox\Support\OutboxTable;
use Illuminate\Database\Eloquent\Casts\AsArrayObject;
use Illuminate\Database\Eloquent\Model;

























final class OutboxRecord extends Model
{
    public $incrementing = true;

    protected $guarded = [];

     
     
     
     
    protected $casts = [
        'channels' => AsArrayObject::class,
        'envelope' => AsArrayObject::class,
        'status' => OutboxStatus::class,
        'attempts' => 'integer',
        'next_attempt_at' => 'datetime',
        'leased_until' => 'datetime',
        'published_at' => 'datetime',
        'last_error_category' => ErrorCategory::class,
    ];

    public function getConnectionName(): ?string
    {
         
        $connection = config('realtime-outbox.connection');

        return $connection ?? parent::getConnectionName();
    }

    public function getTable(): string
    {
        return OutboxTable::resolve();
    }

    public function isLeased(\DateTimeInterface $now): bool
    {
        return $this->leased_until !== null && $this->leased_until->greaterThan($now);
    }
}
