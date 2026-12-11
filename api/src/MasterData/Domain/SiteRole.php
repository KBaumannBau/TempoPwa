<?php

declare(strict_types=1);

namespace App\MasterData\Domain;

/** Roles per site (tempo.person_site_role). */
enum SiteRole: string
{
    /** Bauleitung: own sites for costs and scheduling */
    case SiteManager = 'site_manager';
    /** Responsible foreman (Polier) of the site; a foreman (Vorarbeiter) in this role acts as site foreman */
    case SiteForeman = 'site_foreman';
    /** Vorarbeiter on the site */
    case Foreman = 'foreman';
}
