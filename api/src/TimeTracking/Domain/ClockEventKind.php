<?php

declare(strict_types=1);

namespace App\TimeTracking\Domain;

/** What was tapped (TempoVibe StempelArt: beginn, pause, weiter, wechsel, ende). */
enum ClockEventKind: string
{
    case Start = 'start';
    case Pause = 'pause';
    case Resume = 'resume';
    /** Change of the site during work: the time until now counts for the old site */
    case Switch = 'switch';
    case End = 'end';
}
