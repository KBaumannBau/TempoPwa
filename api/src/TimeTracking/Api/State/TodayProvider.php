<?php

declare(strict_types=1);

namespace App\TimeTracking\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Access\Infrastructure\Security\CurrentDevice;
use App\MasterData\Application\Sites\SiteDirectory;
use App\MasterData\Application\Sites\SiteSummary;
use App\TimeTracking\Api\Resource\DayEventView;
use App\TimeTracking\Api\Resource\PauseView;
use App\TimeTracking\Api\Resource\SiteChoiceView;
use App\TimeTracking\Api\Resource\TodayView;
use App\TimeTracking\Application\TodayQuery;

/**
 * @implements ProviderInterface<TodayView>
 */
final readonly class TodayProvider implements ProviderInterface
{
    public function __construct(private TodayQuery $today, private SiteDirectory $sites, private CurrentDevice $device)
    {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): TodayView
    {
        $s = $this->today->forPerson($this->device->require()->personId);
        $r = $s->result;

        return new TodayView(
            $s->today, $s->serverTime, $s->firstName, $s->employmentType, $s->workDate, $s->status, $r->state->value, $r->start, $r->end,
            $r->workMinutes, $r->pauseMinutes, $r->legalPauseMinutes, $r->autoPauseMinutes, $r->smokingEndsAt, $r->siteId, $s->lastSiteId,
            array_map(DayEventView::of(...), $s->events),
            array_map(static fn (array $p): PauseView => new PauseView($p['from'], $p['to'], $p['minutes'], $p['smoking']), $r->pauses),
            array_map(static fn (SiteSummary $site): SiteChoiceView => new SiteChoiceView(
                $site->id, $site->costCenter, $site->street, $site->postalCodeCity,
                $site->siteForeman !== null ? trim($site->siteForeman->firstName.' '.$site->siteForeman->lastName) : null,
            ), $this->sites->all(false)),
            $s->endMissingDates,
        );
    }
}
