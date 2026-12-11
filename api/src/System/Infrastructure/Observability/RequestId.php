<?php

declare(strict_types=1);

namespace App\System\Infrastructure\Observability;

use Symfony\Component\Uid\Uuid;

/**
 * Correlation id of one request (docs/api/logging.md): from the header X-Request-Id of the client or nginx,
 * otherwise a new UUIDv7 (sortable by time). Only a safe character set is accepted, so the id can go into logs,
 * headers and SQL settings unchanged.
 */
final readonly class RequestId implements \Stringable
{
    public const HEADER = 'X-Request-Id';
    private const PATTERN = '/^[A-Za-z0-9._:-]{8,128}$/';

    private function __construct(public string $value)
    {
    }

    public static function fromHeader(?string $header): self
    {
        $header = trim($header ?? '');

        return preg_match(self::PATTERN, $header) === 1 ? new self($header) : self::generate();
    }

    public static function generate(): self
    {
        return new self(Uuid::v7()->toRfc4122());
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
