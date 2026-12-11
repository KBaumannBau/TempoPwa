<?php

declare(strict_types=1);

namespace App\System\Infrastructure\Observability;

use Symfony\Contracts\Service\ResetInterface;

/** The request id of the running request, for log records, the database context and error responses. */
final class RequestIdHolder implements ResetInterface
{
    private ?RequestId $current = null;

    public function set(RequestId $id): void
    {
        $this->current = $id;
    }

    public function current(): ?RequestId
    {
        return $this->current;
    }

    public function reset(): void
    {
        $this->current = null;
    }
}
