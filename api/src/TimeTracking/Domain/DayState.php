<?php

declare(strict_types=1);

namespace App\TimeTracking\Domain;

/** State of a work day from its clock events (TempoVibe Zustand: aus, arbeit, pause, fertig). */
enum DayState: string
{
    case Off = 'off';
    case Working = 'working';
    case Pause = 'pause';
    case Finished = 'finished';
}
