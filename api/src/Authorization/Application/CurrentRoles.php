<?php

declare(strict_types=1);

namespace App\Authorization\Application;

/** Roles of a person valid today (tempo.person_role). */
interface CurrentRoles
{
    /** @return list<string> */
    public function of(string $personId): array;
}
