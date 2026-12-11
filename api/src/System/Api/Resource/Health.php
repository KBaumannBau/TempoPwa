<?php

declare(strict_types=1);

namespace App\System\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation;
use App\System\Api\State\HealthProvider;

/**
 * Smoke test: is the API running, can it reach the database?
 * Reachable without sign-in, returns no business data.
 */
#[ApiResource(
    shortName: 'Health',
    operations: [
        new Get(
            uriTemplate: '/health',
            openapi: new Operation(
                summary: 'State of the API',
                description: 'Checks that the API is running and the database is reachable.',
            ),
            provider: HealthProvider::class,
        ),
    ],
    formats: ['json' => ['application/json']],
)]
final readonly class Health
{
    public const string OK = 'ok';
    public const string DEGRADED = 'degraded';
    public const string UNAVAILABLE = 'unavailable';

    public function __construct(
        #[ApiProperty(required: true, description: 'ok if all checks pass, otherwise degraded')]
        public string $status,
        #[ApiProperty(required: true, description: 'ok or unavailable')]
        public string $database,
        #[ApiProperty(required: true, description: 'Server time (UTC)')]
        public \DateTimeImmutable $time,
        #[ApiProperty(required: true, description: 'API version, e.g. 0.2.0 or 0.2.0+abc1234 (build from main)')]
        public string $version,
    ) {
    }
}
