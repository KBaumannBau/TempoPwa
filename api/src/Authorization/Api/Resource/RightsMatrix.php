<?php

declare(strict_types=1);

namespace App\Authorization\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Response;
use App\Authorization\Api\State\ChangeRightProcessor;
use App\Authorization\Api\State\RightsMatrixProvider;

/**
 * Rights matrix role × permission for the admin (docs/rights.md): ● all · ◐ own sites · ○ self · – not allowed.
 * Rights per role only, never per person (decision 11.12.2026).
 */
#[ApiResource(
    shortName: 'RightsMatrix',
    operations: [
        new Get(
            uriTemplate: '/office/rights',
            security: "is_granted('action:changeRights')",
            provider: RightsMatrixProvider::class,
            openapi: new Operation(tags: ['Office Admin'], summary: 'Rights matrix in force (tempo.role_permission)'),
        ),
        new Post(
            uriTemplate: '/office/rights',
            status: 200,
            input: RightChangeRequest::class,
            security: "is_granted('action:changeRights')",
            processor: ChangeRightProcessor::class,
            openapi: new Operation(
                tags: ['Office Admin'],
                summary: 'Change one right of a role; applies from the next request and is in the audit log',
                description: '409 `admin_lockout`: the admin role keeps office.use and office.admin. 422 `unknown_role` for an unknown role, permission or scope.',
                responses: [409 => new Response('admin_lockout'), 422 => new Response('unknown_role or invalid input')],
            ),
        ),
    ],
    formats: ['json' => ['application/json']],
)]
final readonly class RightsMatrix
{
    /**
     * @param list<RightsRole>       $roles
     * @param list<RightsPermission> $permissions
     */
    public function __construct(
        #[ApiProperty(required: true, description: 'Roles in the order of the columns')]
        public array $roles,
        #[ApiProperty(required: true, description: 'Permissions in the order of the rows, each with the scope per role')]
        public array $permissions,
        #[ApiProperty(identifier: true, readable: false)]
        public string $id = 'rights',
    ) {
    }
}
