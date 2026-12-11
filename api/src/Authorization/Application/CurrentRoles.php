<?php

declare(strict_types=1);

namespace App\Authorization\Application;

/** Roles of a person valid today, including roles held as a stand-in (tempo.roles_of). */
interface CurrentRoles
{
    /** @return list<string> */
    public function of(string $personId): array;
}
