<?php

declare(strict_types=1);

namespace App\Access\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;

/** The signed-in person at the office computer and when the session ends. */
final readonly class OfficeSessionView
{
    public function __construct(
        #[ApiProperty(required: true)]
        public AccountView $account,
        #[ApiProperty(required: true, description: 'End of the session if there is no further request (UTC, ISO 8601); every request moves it, up to the maximum duration')]
        public string $endsAt,
        #[ApiProperty(required: true, description: 'Idle timeout in seconds (1800)')]
        public int $idleTimeoutSeconds,
    ) {
    }
}
