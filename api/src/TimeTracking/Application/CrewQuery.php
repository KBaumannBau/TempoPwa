<?php

declare(strict_types=1);

namespace App\TimeTracking\Application;

use App\TimeTracking\Domain\DayCalculator;
use Psr\Clock\ClockInterface;

/** Who clocked today on the sites, with the state now (working, pause, finished). */
final readonly class CrewQuery
{
    public function __construct(private CrewReader $reader, private ClockInterface $clock)
    {
    }

    /**
     * @param list<string> $siteIds
     *
     * @return list<CrewMember> by last name
     */
    public function today(array $siteIds): array
    {
        if ($siteIds === []) {
            return [];
        }
        $now = $this->clock->now();
        $today = $now->setTimezone(new \DateTimeZone(ClockIn::TIMEZONE))->format('Y-m-d');
        $crew = [];
        foreach ($this->reader->onSites($siteIds, $today) as $person) {
            $result = DayCalculator::calculate($person['events'], $now);
            $onSite = array_values(array_filter($person['events'], static fn ($e): bool => \in_array($e->siteId, $siteIds, true)));
            $last = end($person['events']);
            $siteId = $result->siteId !== null && \in_array($result->siteId, $siteIds, true) ? $result->siteId : (end($onSite) ?: null)?->siteId;
            if ($siteId === null || $last === false) {
                continue;
            }
            $crew[] = new CrewMember($person['personId'], $person['firstName'], $person['lastName'], $result, $siteId, $last->time);
        }
        usort($crew, static fn (CrewMember $a, CrewMember $b): int => [$a->lastName, $a->firstName] <=> [$b->lastName, $b->firstName]);

        return $crew;
    }
}
