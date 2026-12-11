<?php

declare(strict_types=1);

namespace App\System\Infrastructure\Database;

/** Where a request comes from (ADR 0005): the phone app or the office app. Recorded in the audit log. */
enum Channel: string
{
    case Mobile = 'mobile';
    case Office = 'office';

    public static function fromPath(string $path): ?self
    {
        return match (true) {
            str_starts_with($path, '/api/mobile/') => self::Mobile,
            str_starts_with($path, '/api/office/') => self::Office,
            default => null,
        };
    }
}
