<?php

declare(strict_types=1);

namespace App\TimeTracking\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation;
use App\TimeTracking\Api\State\TodayProvider;

/**
 * The own day for the clock screen (TempoVibe /ma/heute) and the read model of the phone (docs/pwa/offline.md):
 * the valid events, the calculation of the server and the sites to choose. The phone adds events from its outbox
 * as a preview until they are confirmed.
 */
#[ApiResource(
    shortName: 'Today',
    operations: [
        new Get(
            uriTemplate: '/mobile/today',
            security: "is_granted('app.worker')",
            provider: TodayProvider::class,
            openapi: new Operation(tags: ['Clocking'], summary: 'Own current work day with calculation, and the active sites'),
        ),
    ],
    formats: ['json' => ['application/json']],
)]
final readonly class TodayView
{
    /**
     * @param list<DayEventView> $events
     * @param list<PauseView> $pauses
     * @param list<SiteChoiceView> $sites
     * @param list<string> $endMissingDates
     */
    public function __construct(
        #[ApiProperty(required: true, description: 'Today in German time (Y-m-d)')]
        public string $today,
        #[ApiProperty(required: true, description: 'Server time of the answer (clock difference of the phone)')]
        public \DateTimeImmutable $serverTime,
        #[ApiProperty(required: true)]
        public string $firstName,
        #[ApiProperty(required: true, description: 'wage_earner, salaried, apprentice')]
        public string $employmentType,
        #[ApiProperty(required: true, description: 'Date of the current work day (the day before for a shift over midnight)')]
        public string $workDate,
        #[ApiProperty(required: true, example: 'open')]
        public string $status,
        #[ApiProperty(required: true, description: 'off, working, pause, finished', example: 'working')]
        public string $state,
        #[ApiProperty(required: true)]
        public ?\DateTimeImmutable $start,
        #[ApiProperty(required: true)]
        public ?\DateTimeImmutable $end,
        #[ApiProperty(required: true)]
        public int $workMinutes,
        #[ApiProperty(required: true)]
        public int $pauseMinutes,
        #[ApiProperty(required: true, description: 'Pause blocks of at least 15 minutes (§ 4 ArbZG)')]
        public int $legalPauseMinutes,
        #[ApiProperty(required: true, description: 'Missing legal pause deducted at the end')]
        public int $autoPauseMinutes,
        #[ApiProperty(required: true, description: 'Planned end of a running smoking break')]
        public ?\DateTimeImmutable $smokingEndsAt,
        #[ApiProperty(required: true, description: 'Current site (last event with a site)')]
        public ?string $siteId,
        #[ApiProperty(required: true, description: 'Site of the last clock event of the person (proposal for the start)')]
        public ?string $lastSiteId,
        #[ApiProperty(required: true)]
        public array $events,
        #[ApiProperty(required: true)]
        public array $pauses,
        #[ApiProperty(required: true, description: 'Active sites, by cost center descending')]
        public array $sites,
        #[ApiProperty(required: true, description: 'Earlier days of the last 10 where the end is missing')]
        public array $endMissingDates,
    ) {
    }
}
