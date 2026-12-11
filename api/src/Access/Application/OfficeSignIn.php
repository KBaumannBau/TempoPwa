<?php

declare(strict_types=1);

namespace App\Access\Application;

use App\Access\Domain\OfficeSessionKey;

/** A started or confirmed office session. `key` is only set right after signing in. */
final readonly class OfficeSignIn
{
    public function __construct(
        public string $personId,
        public ?OfficeSessionKey $key,
        /** When the session ends if nothing happens until then */
        public \DateTimeImmutable $endsAt,
        public ?string $sessionId = null,
    ) {
    }
}
