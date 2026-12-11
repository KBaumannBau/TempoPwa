<?php

declare(strict_types=1);

namespace App\Staff\Domain;

/** Group of an employee; it decides the tariff rules (TempoVibe Gruppe). */
enum EmploymentType: string
{
    /** Gewerblich (BRTV Bau) */
    case WageEarner = 'wage_earner';
    /** Angestellt (RTV) */
    case Salaried = 'salaried';
    /** Auszubildend */
    case Apprentice = 'apprentice';
}
