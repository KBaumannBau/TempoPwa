<?php

declare(strict_types=1);

namespace App\Authorization\Application;

use App\Authorization\Domain\Actor;
use App\Authorization\Domain\SiteResponsibility;

/** Builds the actor of a person from her current roles and her responsibility for sites. */
final readonly class ActorFactory
{
    public function __construct(private CurrentRoles $roles, private SiteResponsibility $sites)
    {
    }

    public function forPerson(string $personId): Actor
    {
        $roles = $this->roles->of($personId);

        return new Actor($personId, $roles, \in_array('foreman', $roles, true) && $this->sites->isResponsibleForemanOfActiveSite($personId));
    }
}
