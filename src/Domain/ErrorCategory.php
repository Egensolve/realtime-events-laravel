<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Domain;






enum ErrorCategory: string
{
     
    case TransientNetwork = 'transient_network';

     
    case TransientRateLimited = 'transient_rate_limited';

     
    case TransientServer = 'transient_server';

    


    case TransientUnknown = 'transient_unknown';

    

    case PermanentValidation = 'permanent_validation';

    

    case PermanentRejected = 'permanent_rejected';

    public function isTransient(): bool
    {
        return match ($this) {
            self::TransientNetwork, self::TransientRateLimited, self::TransientServer, self::TransientUnknown => true,
            self::PermanentValidation, self::PermanentRejected => false,
        };
    }

    public function storedDetail(): string
    {
        return match ($this) {
            self::TransientNetwork => 'The publisher reported a transient network failure.',
            self::TransientRateLimited => 'The publisher reported bounded backpressure.',
            self::TransientServer => 'The publisher reported a transient server failure.',
            self::TransientUnknown => 'The publisher failed with an unclassified transient error.',
            self::PermanentValidation => 'The stored publication failed protocol validation.',
            self::PermanentRejected => 'The publisher permanently rejected the publication.',
        };
    }
}
