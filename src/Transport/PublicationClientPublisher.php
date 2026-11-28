<?php

declare(strict_types=1);

namespace Egensolve\Realtime\LaravelOutbox\Transport;

use Egensolve\Realtime\Contracts\Envelope;
use Egensolve\Realtime\Contracts\Publish\CurlTransport;
use Egensolve\Realtime\Contracts\Publish\PublicationClient;
use Egensolve\Realtime\Contracts\Publish\PublicationOutcome;
use Egensolve\Realtime\Contracts\Publish\PublicationResult;
use Egensolve\Realtime\Contracts\Publish\PublicationTransportException;
use Egensolve\Realtime\Contracts\Publish\Transport as PublicationHttpTransport;
use Egensolve\Realtime\Contracts\ValidationError;
use Egensolve\Realtime\LaravelOutbox\Contracts\Publisher;
use Egensolve\Realtime\LaravelOutbox\Contracts\PublishException;
use Egensolve\Realtime\LaravelOutbox\Contracts\PublishReceipt;
use Egensolve\Realtime\LaravelOutbox\Domain\ErrorCategory;
use Egensolve\Realtime\LaravelOutbox\Support\EnvelopeSerializer;















final readonly class PublicationClientPublisher implements Publisher
{
    public function __construct(
        private PublicationClient $client,
    ) {
    }

    


    public static function fromConfig(array $config, ?PublicationHttpTransport $transport = null): self
    {
        $baseUrl = $config['base_url'] ?? null;
        $appKey = $config['app_key'] ?? null;
        $appSecret = $config['app_secret'] ?? null;

        if (!\is_string($baseUrl) || $baseUrl === '') {
            throw new \InvalidArgumentException('realtime-outbox.gateway.base_url must be configured to bind PublicationClientPublisher.');
        }

        if (!\is_string($appKey) || $appKey === '' || !\is_string($appSecret) || $appSecret === '') {
            throw new \InvalidArgumentException('realtime-outbox.gateway.app_key and app_secret must be configured to bind PublicationClientPublisher.');
        }

        $timeoutSeconds = (int) $config['timeout_seconds'];

        $client = new PublicationClient(
            $baseUrl,
            $appKey,
            $appSecret,
            $transport ?? new CurlTransport(),
            $timeoutSeconds,
        );

        return new self($client);
    }

    public function publish(Envelope $envelope, array $channels): PublishReceipt
    {
        try {
            $result = $this->client->publish(EnvelopeSerializer::toJson($envelope), $channels);
        } catch (PublicationTransportException $e) {
             
             
             
            throw new PublishException(ErrorCategory::TransientNetwork, 'No response from the ERS publication gateway.', $e);
        } catch (ValidationError $e) {
             
             
            throw new PublishException(ErrorCategory::PermanentValidation, 'Envelope or channel failed validation: ' . $e->getMessage(), $e);
        }

        return $this->receiptFor($result);
    }

    private function receiptFor(PublicationResult $result): PublishReceipt
    {
        return match ($result->outcome) {
            PublicationOutcome::Accepted, PublicationOutcome::Replayed => new PublishReceipt(new \DateTimeImmutable()),
            PublicationOutcome::RejectedPermanently => throw new PublishException(
                ErrorCategory::PermanentRejected,
                \sprintf('ERS publication gateway rejected the event permanently (HTTP %d%s).', $result->httpStatus, $result->errorCode !== null ? ", {$result->errorCode}" : ''),
            ),
            PublicationOutcome::ConflictingReuse => throw new PublishException(
                 
                 
                 
                ErrorCategory::PermanentRejected,
                \sprintf('ERS publication gateway rejected the event: id %s is already used for a different envelope or channel set.', $result->eventId),
            ),
            PublicationOutcome::RetryableFailure => throw new PublishException(
                $this->transientCategoryFor($result),
                \sprintf('ERS publication gateway returned a retryable failure (HTTP %d%s).', $result->httpStatus, $result->errorCode !== null ? ", {$result->errorCode}" : ''),
            ),
        };
    }

    private function transientCategoryFor(PublicationResult $result): ErrorCategory
    {
        return match (true) {
            $result->httpStatus === 429 => ErrorCategory::TransientRateLimited,
            $result->httpStatus >= 500 => ErrorCategory::TransientServer,
            default => ErrorCategory::TransientServer,
        };
    }
}
