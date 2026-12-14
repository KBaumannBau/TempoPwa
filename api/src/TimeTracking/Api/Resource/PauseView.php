<?php

declare(strict_types=1);

namespace App\TimeTracking\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;

final readonly class PauseView
{
    public function __construct(
        #[ApiProperty(required: true)]
        public \DateTimeImmutable $from,
        #[ApiProperty(required: true, description: 'null = running')]
        public ?\DateTimeImmutable $to,
        #[ApiProperty(required: true)]
        public int $minutes,
        #[ApiProperty(required: true)]
        public bool $smoking,
    ) {
    }
}
