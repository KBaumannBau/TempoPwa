<?php

declare(strict_types=1);

namespace App\Access\Application;

/** Where the person signed in with the one-time password and sets the own password. */
enum RegistrationChannel: string
{
    case Phone = 'phone';
    case Office = 'office';
}
