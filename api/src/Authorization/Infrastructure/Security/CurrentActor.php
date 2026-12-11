<?php

declare(strict_types=1);

namespace App\Authorization\Infrastructure\Security;

use App\Access\Infrastructure\Security\AuthenticatedOfficeUser;
use App\Access\Infrastructure\Security\AuthenticatedUser;
use App\Authorization\Application\ActorFactory;
use App\Authorization\Domain\Actor;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Contracts\Service\ResetInterface;

/** The actor of the signed-in user (phone or office), built once per request. */
final class CurrentActor implements ResetInterface
{
    /** @var array<string, Actor> */
    private array $actors = [];

    public function __construct(private readonly ActorFactory $factory)
    {
    }

    public function of(?UserInterface $user): ?Actor
    {
        $personId = match (true) {
            $user instanceof AuthenticatedUser, $user instanceof AuthenticatedOfficeUser => $user->personId,
            default => null,
        };

        return $personId === null ? null : $this->actors[$personId] ??= $this->factory->forPerson($personId);
    }

    public function reset(): void
    {
        $this->actors = [];
    }
}
