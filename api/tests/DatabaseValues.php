<?php

declare(strict_types=1);

namespace App\Tests;

use PHPUnit\Framework\Assert;

/** Typed access to values read with DBAL in tests (PHPStan level 9: DBAL returns mixed). */
trait DatabaseValues
{
    /** @return array<string, mixed> */
    private static function jsonColumn(mixed $value): array
    {
        Assert::assertIsString($value);
        $decoded = json_decode($value, true, flags: \JSON_THROW_ON_ERROR);
        Assert::assertIsArray($decoded);

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }

    /** bytea comes as a stream resource from pdo_pgsql */
    private static function bytes(mixed $value): string
    {
        Assert::assertIsResource($value);

        return (string) stream_get_contents($value);
    }

    private static function text(mixed $value): string
    {
        Assert::assertIsString($value);

        return $value;
    }

    private static function integer(mixed $value): int
    {
        Assert::assertTrue(\is_int($value) || (\is_string($value) && ctype_digit($value)), 'integer expected');

        return (int) $value;
    }
}
