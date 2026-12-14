<?php

declare(strict_types=1);

namespace App\TimeTracking\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Validator\Constraints as Assert;

final class ClockEventRequest
{
    #[Assert\NotBlank]
    #[Assert\Uuid]
    #[ApiProperty(description: 'Id made on the phone (UUID v7); the same id twice is stored once', example: '0193c8a4-6f1e-7a3b-9c2d-1e2f3a4b5c6d')]
    public string $eventId = '';

    #[Assert\Choice(choices: ['start', 'pause', 'resume', 'switch', 'end'])]
    public string $kind = '';

    #[Assert\NotBlank]
    #[Assert\DateTime(format: \DateTimeInterface::ATOM)]
    #[ApiProperty(description: 'Time on the phone when tapped, with offset', example: '2026-12-14T06:58:00+01:00')]
    public string $clientTime = '';

    #[Assert\Uuid]
    #[ApiProperty(description: 'Site; required for start and switch')]
    public ?string $siteId = null;

    #[ApiProperty(description: 'Smoking break (only with pause): ends by itself after 5 minutes')]
    public bool $smoking = false;

    #[ApiProperty(description: 'Site chosen by hand instead of the planned one')]
    public bool $chosenByHand = false;

    #[Assert\Length(max: 200)]
    #[ApiProperty(description: 'Reason for a site chosen by hand')]
    public ?string $reason = null;
}
