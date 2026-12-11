<?php

declare(strict_types=1);

namespace App\MasterData\Application;

/** Company-wide settings (tempo.setting), e.g. company_number, invitation_valid_days. */
interface Settings
{
    /** Decoded JSON value, null if the key does not exist */
    public function get(string $key): mixed;

    public function int(string $key, int $default): int;

    public function string(string $key, string $default): string;
}
