<?php

declare(strict_types=1);

namespace App\Access\Infrastructure\Security;

use Symfony\Component\Security\Core\User\UserInterface;

/** A person signed in at an office computer (office session, ADR 0005). */
final readonly class AuthenticatedOfficeUser implements UserInterface
{
    public const ROLE = 'ROLE_OFFICE';

    public function __construct(public string $personId, public string $sessionId, public \DateTimeImmutable $endsAt)
    {
    }

    public function getRoles(): array
    {
        return [self::ROLE];
    }

    public function getUserIdentifier(): string
    {
        \assert($this->personId !== '');

        return $this->personId;
    }
}
