<?php

declare(strict_types=1);

namespace App\TimeTracking\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use App\TimeTracking\Application\CrewMember;

/** Who clocked today on one of the own sites (TempoVibe PcPolier „Kolonne heute“). */
final readonly class CrewMemberView
{
    public function __construct(
        #[ApiProperty(required: true)]
        public string $personId,
        #[ApiProperty(required: true)]
        public string $firstName,
        #[ApiProperty(required: true)]
        public string $lastName,
        #[ApiProperty(required: true, description: 'Site now (last event), one of the own sites')]
        public string $siteId,
        #[ApiProperty(required: true, description: 'working, pause, finished', example: 'working')]
        public string $state,
        #[ApiProperty(required: true)]
        public ?\DateTimeImmutable $start,
        #[ApiProperty(required: true)]
        public ?\DateTimeImmutable $end,
        #[ApiProperty(required: true, description: 'Worked minutes until now')]
        public int $workMinutes,
        #[ApiProperty(required: true)]
        public \DateTimeImmutable $lastEventAt,
        #[ApiProperty(required: true, description: 'Not finished, and the shift is longer ago than it can last')]
        public bool $endMissing,
    ) {
    }

    public static function of(CrewMember $m): self
    {
        $r = $m->result;

        return new self($m->personId, $m->firstName, $m->lastName, $m->siteId, $r->state->value, $r->start, $r->end, $r->workMinutes, $m->lastEventAt, $r->endMissing);
    }
}
