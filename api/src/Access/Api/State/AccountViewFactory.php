<?php

declare(strict_types=1);

namespace App\Access\Api\State;

use App\Access\Api\Resource\AccountView;
use App\Access\Application\ProfileReader;
use App\Authorization\Application\AccessDecider;
use App\Authorization\Application\ActorFactory;

/** The signed-in person for the apps: profile plus the permissions of the rights table (menus, pages). */
final readonly class AccountViewFactory
{
    public function __construct(private ProfileReader $profiles, private ActorFactory $actors, private AccessDecider $decider)
    {
    }

    public function forPerson(string $personId): AccountView
    {
        $profile = $this->profiles->forPerson($personId);
        $actor = $this->actors->forPerson($personId);
        // A foreman responsible for a site uses the site foreman's pages (TempoVibe appRolle)
        $role = $profile->primaryRole === 'foreman' && $actor->actsAsSiteForeman() ? 'site_foreman' : $profile->primaryRole;

        return AccountView::fromProfile($profile, $role, $this->decider->permissions($actor));
    }
}
