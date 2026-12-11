<?php

declare(strict_types=1);

namespace App\Access\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Operation;
use App\Access\Api\State\TechnicalLogProvider;

/**
 * Protocol for the admin: only technical entries (sign-ins, changes to accounts, roles, devices, second factor and
 * rights), no business content. Hashes and secrets are masked (***).
 */
#[ApiResource(
    shortName: 'TechnicalLogEntry',
    operations: [
        new GetCollection(
            uriTemplate: '/office/technical-log',
            paginationEnabled: false,
            security: "is_granted('action:viewTechnicalLog')",
            provider: TechnicalLogProvider::class,
            parameters: ['limit' => new QueryParameter(schema: ['type' => 'integer', 'minimum' => 1, 'maximum' => 500], description: 'Entries, default 200')],
            openapi: new Operation(tags: ['Office Admin'], summary: 'Technical protocol, newest first'),
        ),
    ],
    formats: ['json' => ['application/json']],
)]
final readonly class TechnicalLogEntryView
{
    /**
     * @param list<TechnicalLogChange> $changes
     */
    public function __construct(
        #[ApiProperty(identifier: true, required: true)]
        public int $id,
        #[ApiProperty(required: true)]
        public \DateTimeImmutable $occurredAt,
        #[ApiProperty(required: true, description: 'Who did it (name); null for the system')]
        public ?string $actor,
        #[ApiProperty(required: true, openapiContext: ['enum' => ['mobile', 'office', null]])]
        public ?string $channel,
        #[ApiProperty(required: true, openapiContext: ['enum' => ['INSERT', 'UPDATE', 'DELETE', 'SIGN_IN']])]
        public string $action,
        #[ApiProperty(required: true, description: 'Table, e.g. account, person_role, device, second_factor, role_permission')]
        public string $table,
        #[ApiProperty(required: true, description: 'Whom it concerns (person) or the role of a right')]
        public ?string $subject,
        #[ApiProperty(required: true, description: 'For SIGN_IN: signed_in, sign_in_failed, second_factor_failed, second_factor_set_up, signed_out, session_ended')]
        public ?string $event,
        #[ApiProperty(required: true)]
        public array $changes,
    ) {
    }
}
