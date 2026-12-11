<?php

declare(strict_types=1);

namespace App\System\Infrastructure\Database;

/**
 * Who works with the database in this request (docs/database/foundation.md).
 *
 * Holds the values that RequestContextDriver and DatabaseSession write into the PostgreSQL session: the role
 * tempo_app (so row level security applies) and app.person_id, app.role, app.channel for policies and the
 * audit log, app.request_id and application_name for the correlation with the logs (docs/api/logging.md). Outside HTTP requests (migrations, console) nothing is active and the owner works as before.
 */
final class RequestContext
{
    public const APP_ROLE = 'tempo_app';

    private bool $active = false;
    private ?string $personId = null;
    private ?Channel $channel = null;
    private ?string $requestId = null;

    public function activate(?Channel $channel, ?string $requestId = null): void
    {
        $this->active = true;
        $this->channel = $channel;
        $this->requestId = $requestId;
    }

    public function identify(string $personId, Channel $channel): void
    {
        $this->personId = $personId;
        $this->channel = $channel;
    }

    public function clear(): void
    {
        $this->active = false;
        $this->personId = null;
        $this->channel = null;
        $this->requestId = null;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function personId(): ?string
    {
        return $this->personId;
    }

    public function channel(): ?Channel
    {
        return $this->channel;
    }

    /**
     * Statements that put a fresh or running connection into this context.
     *
     * @return list<array{0: string, 1: list<string>}>
     */
    public function statements(): array
    {
        if (!$this->active) {
            return [];
        }

        return [
            ['SET ROLE '.self::APP_ROLE, []],
            [<<<'SQL'
                SELECT set_config('app.person_id', ?, false),
                       set_config('app.channel', ?, false),
                       set_config('app.role', coalesce((
                         SELECT string_agg(r.role, ',' ORDER BY r.role) FROM tempo.person_role r
                         WHERE r.person_id = nullif(?, '')::uuid
                           AND r.valid_from <= current_date AND (r.valid_to IS NULL OR r.valid_to >= current_date)
                       ), ''), false),
                       set_config('app.reason', '', false),
                       set_config('app.request_id', ?, false),
                       set_config('application_name', left('tempo ' || ?, 63), false)
                SQL, [$this->personId ?? '', $this->channel->value ?? '', $this->personId ?? '', $this->requestId ?? '', $this->requestId ?? '']],
        ];
    }

    /** @return list<array{0: string, 1: list<string>}> */
    public static function resetStatements(): array
    {
        return [
            ['RESET ROLE', []],
            ["SELECT set_config('app.person_id', '', false), set_config('app.channel', '', false), set_config('app.role', '', false), set_config('app.reason', '', false), set_config('app.request_id', '', false), set_config('application_name', 'tempo', false)", []],
        ];
    }
}
