<?php

declare(strict_types=1);

namespace App\Access\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;

/**
 * The signed-in person at the office computer and when the session ends. After the one-time password from the letter
 * there is no session yet: passwordChangeRequired is true, endsAt and idleTimeoutSeconds are null.
 */
final readonly class OfficeSessionView
{
    public function __construct(
        #[ApiProperty(required: true)]
        public AccountView $account,
        #[ApiProperty(required: true, description: 'End of the session if there is no further request (UTC, ISO 8601); every request moves it, up to the maximum duration. Null while the own password is missing.')]
        public ?string $endsAt,
        #[ApiProperty(required: true, description: 'Idle timeout in seconds (1800). Null while the own password is missing.')]
        public ?int $idleTimeoutSeconds,
        #[ApiProperty(required: true, description: 'true after the one-time password from the letter: set the own password with POST /api/office/auth/password first')]
        public bool $passwordChangeRequired = false,
    ) {
    }

    public static function session(AccountView $account, \DateTimeImmutable $endsAt, int $idleTimeoutSeconds): self
    {
        return new self($account, $endsAt->setTimezone(new \DateTimeZone('UTC'))->format(\DATE_ATOM), $idleTimeoutSeconds);
    }

    public static function passwordChangeRequired(AccountView $account): self
    {
        return new self($account, null, null, true);
    }
}
