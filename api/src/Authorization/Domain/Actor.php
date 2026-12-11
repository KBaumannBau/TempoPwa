<?php

declare(strict_types=1);

namespace App\Authorization\Domain;

/**
 * The signed-in person as the rights see her: current roles of the schema, plus site foreman if she is a foreman
 * and the responsible site foreman of an active site (TempoVibe appRolle). Pay and allowances keep the real role.
 */
final readonly class Actor
{
    /** @var list<string> */
    public array $roles;

    /** @param list<string> $roles */
    public function __construct(public string $personId, array $roles, bool $responsibleForemanOfActiveSite = false)
    {
        if ($responsibleForemanOfActiveSite && \in_array('foreman', $roles, true) && !\in_array('site_foreman', $roles, true)) {
            $roles[] = 'site_foreman';
        }
        $this->roles = $roles;
    }

    /** The role the start page and the phone menu follow (TempoVibe appRolle). */
    public function actsAsSiteForeman(): bool
    {
        return \in_array('site_foreman', $this->roles, true);
    }
}
