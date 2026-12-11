<?php

declare(strict_types=1);

namespace App\Access\Application;

/**
 * After a correct password at the office: the second factor is next. With $setupSecret the person has none yet and
 * adds the secret to an authenticator app (QR code) first.
 */
final readonly class SecondFactorChallenge
{
    public function __construct(
        public string $personId,
        #[\SensitiveParameter] public ?string $setupSecret = null,
        public ?string $setupUri = null,
    ) {
    }

    public function isSetup(): bool
    {
        return $this->setupSecret !== null;
    }
}
