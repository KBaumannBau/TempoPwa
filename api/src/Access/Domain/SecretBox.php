<?php

declare(strict_types=1);

namespace App\Access\Domain;

/** Encrypts secrets that must be read again (TOTP), unlike passwords, which are only hashed. */
interface SecretBox
{
    public function seal(#[\SensitiveParameter] string $plain): string;

    /** Null if the value was not sealed with this key */
    public function open(string $sealed): ?string;
}
