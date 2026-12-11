<?php

declare(strict_types=1);

namespace App\Access\Infrastructure\Doctrine;

use App\Access\Application\SignInLog;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;

/** Writes sign-ins with audit.sign_in() (runs as tempo_app, the function is SECURITY DEFINER). */
final readonly class DbalSignInLog implements SignInLog
{
    public function __construct(private Connection $connection, private LoggerInterface $logger)
    {
    }

    public function record(?string $personId, string $channel, string $event, array $detail = []): void
    {
        try {
            $this->connection->executeStatement(
                'SELECT audit.sign_in(:person, :channel, :event, CAST(:detail AS jsonb))',
                ['person' => $personId, 'channel' => $channel, 'event' => $event, 'detail' => json_encode($detail, \JSON_THROW_ON_ERROR)],
            );
        } catch (\Throwable $error) {
            // The sign-in itself must not fail because of the protocol; the log shows the gap with the request id
            $this->logger->error('Access: sign-in protocol not written', ['event' => $event, 'person' => $personId, 'exception' => $error]);
        }
    }
}
