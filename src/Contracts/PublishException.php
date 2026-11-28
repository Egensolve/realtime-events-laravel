<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Contracts;

use Egensolve\Realtime\LaravelOutbox\Domain\ErrorCategory;







final class PublishException extends \RuntimeException
{
    public function __construct(
        private readonly ErrorCategory $category,
        string $message,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function category(): ErrorCategory
    {
        return $this->category;
    }

    



    public function storedDetail(): string
    {
        return $this->category->storedDetail();
    }
}
