<?php

declare(strict_types=1);

namespace App\System\Infrastructure\Database;

use Doctrine\DBAL\Connection;

/**
 * The one place that sets who works with the database (CLAUDE.md, row level security).
 *
 * activate() switches to the role tempo_app, identify() sets app.person_id, app.role and app.channel, clear()
 * returns the connection to the login user. A connection that is opened later picks the context up in
 * RequestContextDriver; a running one gets it here.
 */
final readonly class DatabaseSession
{
    public function __construct(private Connection $connection, private RequestContext $context)
    {
    }

    public function activate(?Channel $channel, ?string $requestId = null): void
    {
        $this->context->activate($channel, $requestId);
        $this->apply($this->context->statements());
    }

    public function identify(string $personId, Channel $channel): void
    {
        if (!$this->context->isActive()) {
            return;
        }
        $this->context->identify($personId, $channel);
        $this->apply($this->context->statements());
    }

    public function clear(): void
    {
        $wasActive = $this->context->isActive();
        $this->context->clear();
        if ($wasActive) {
            $this->apply(RequestContext::resetStatements());
        }
    }

    /**
     * Runs $work in a transaction whose changes carry a reason in the audit log (app.reason, e.g. for corrections).
     *
     * @template T
     *
     * @param callable(): T $work
     *
     * @return T
     */
    public function withReason(string $reason, callable $work): mixed
    {
        return $this->connection->transactional(function () use ($reason, $work): mixed {
            $this->connection->executeQuery("SELECT set_config('app.reason', ?, true)", [$reason]);

            return $work();
        });
    }

    /** @param list<array{0: string, 1: list<string>}> $statements */
    private function apply(array $statements): void
    {
        if (!$this->connection->isConnected()) {
            return;
        }
        foreach ($statements as [$sql, $values]) {
            $this->connection->executeQuery($sql, $values);
        }
    }
}
