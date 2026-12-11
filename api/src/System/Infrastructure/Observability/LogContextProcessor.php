<?php

declare(strict_types=1);

namespace App\System\Infrastructure\Observability;

use App\System\Infrastructure\Database\RequestContext;
use Monolog\Attribute\AsMonologProcessor;
use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

/**
 * Adds the correlation fields to every log record (docs/api/logging.md): request_id, channel and the
 * pseudonymous person_id. Never names, passwords, cookies or tokens.
 */
#[AsMonologProcessor]
final readonly class LogContextProcessor implements ProcessorInterface
{
    public function __construct(private RequestIdHolder $requestId, private RequestContext $context)
    {
    }

    public function __invoke(LogRecord $record): LogRecord
    {
        $extra = array_filter([
            'request_id' => $this->requestId->current()?->value,
            'channel' => $this->context->channel()?->value,
            'person_id' => $this->context->personId(),
        ], static fn (?string $value): bool => $value !== null);

        return $extra === [] ? $record : $record->with(extra: [...$record->extra, ...$extra]);
    }
}
