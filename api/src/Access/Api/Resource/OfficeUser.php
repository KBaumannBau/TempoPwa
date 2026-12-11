<?php

declare(strict_types=1);

namespace App\Access\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Response;
use App\Access\Api\State\CreateUserProcessor;
use App\Access\Api\State\LockUserProcessor;
use App\Access\Api\State\ResetSecondFactorProcessor;
use App\Access\Api\State\SetUserRoleProcessor;
use App\Access\Api\State\UnlockUserProcessor;
use App\Access\Api\State\UserProvider;
use App\Access\Application\Admin\UserSummary;

/**
 * A user in "Benutzer und Rollen" (TempoVibe /pc/admin, PcAdmin). Only for the right office.admin: the admin manages
 * access and roles and sees no hours, absences, wages or costs.
 */
#[ApiResource(
    shortName: 'OfficeUser',
    operations: [
        new GetCollection(
            uriTemplate: '/office/users',
            paginationEnabled: false,
            security: "is_granted('action:viewUsers')",
            provider: UserProvider::class,
            openapi: new Operation(tags: ['Office Admin'], summary: 'Users (own staff) with role, access and second factor'),
        ),
        new Get(
            uriTemplate: '/office/users/{id}',
            security: "is_granted('action:viewUsers')",
            provider: UserProvider::class,
            openapi: new Operation(tags: ['Office Admin'], summary: 'One user'),
        ),
        new Post(
            uriTemplate: '/office/users',
            input: NewUserRequest::class,
            security: "is_granted('action:createPerson') and is_granted('office.admin')",
            processor: CreateUserProcessor::class,
            openapi: new Operation(
                tags: ['Office Admin'],
                summary: 'Create a user: person with a company-wide role and an invited account',
                description: 'Next: `POST /api/office/users/{id}/letter` for the letter with the one-time password. 409 `personnel_number_taken`, `email_taken`; 422 `unknown_role`.',
                responses: [409 => new Response(self::CONFLICT), 422 => new Response('Invalid input or unknown_role')],
            ),
        ),
        new Post(
            uriTemplate: '/office/users/{id}/role',
            status: 200,
            input: UserRoleRequest::class,
            read: false,
            security: "is_granted('action:setUserRole')",
            processor: SetUserRoleProcessor::class,
            openapi: new Operation(
                tags: ['Office Admin'],
                summary: 'Change the company-wide role (from today; the old role ends yesterday, nothing is deleted)',
                description: 'Roles per site come from the site list. 409 `own_account`: the own admin role cannot be removed.',
                responses: [404 => new Response('user_not_found'), 409 => new Response(self::CONFLICT), 422 => new Response('unknown_role')],
            ),
        ),
        new Post(
            uriTemplate: '/office/users/{id}/lock',
            status: 200,
            input: false,
            read: false,
            security: "is_granted('action:setAccess') and is_granted('office.admin')",
            processor: LockUserProcessor::class,
            openapi: new Operation(
                tags: ['Office Admin'],
                summary: 'Lock the access: no sign-in, the phone and all office sessions are signed out at once',
                responses: [404 => new Response('user_not_found'), 409 => new Response(self::CONFLICT)],
            ),
        ),
        new Post(
            uriTemplate: '/office/users/{id}/unlock',
            status: 200,
            input: false,
            read: false,
            security: "is_granted('action:setAccess') and is_granted('office.admin')",
            processor: UnlockUserProcessor::class,
            openapi: new Operation(tags: ['Office Admin'], summary: 'Unlock the access (active again, or invited if no own password yet)', responses: [404 => new Response('user_not_found')]),
        ),
        new Post(
            uriTemplate: '/office/users/{id}/second-factor/reset',
            status: 200,
            input: false,
            read: false,
            security: "is_granted('action:resetSecondFactor')",
            processor: ResetSecondFactorProcessor::class,
            openapi: new Operation(
                tags: ['Office Admin'],
                summary: 'Reset the second factor (authenticator app lost)',
                description: 'Removes the app and the recovery codes and ends the office sessions. At the next office sign-in the person scans a new QR code. The phone stays signed in.',
                responses: [404 => new Response('user_not_found')],
            ),
        ),
    ],
    formats: ['json' => ['application/json']],
)]
final readonly class OfficeUser
{
    public const CONFLICT = 'Not possible: own_account, personnel_number_taken, email_taken, account_locked';

    /**
     * @param list<OfficeUserSiteRole> $siteRoles
     */
    public function __construct(
        #[ApiProperty(identifier: true, required: true, description: 'Person id')]
        public string $id,
        #[ApiProperty(required: true, description: 'Personnel number, also the username')]
        public ?string $personnelNumber,
        #[ApiProperty(required: true)]
        public string $firstName,
        #[ApiProperty(required: true)]
        public string $lastName,
        #[ApiProperty(required: true, description: 'E-mail for the office sign-in')]
        public ?string $email,
        #[ApiProperty(required: true, description: 'Company-wide role (tempo.role key)', example: 'skilled_worker')]
        public ?string $role,
        #[ApiProperty(required: true, description: 'none (no app), invited (letter issued), active or locked; null without account', openapiContext: ['enum' => ['none', 'invited', 'active', 'locked', null]])]
        public ?string $accessStatus,
        #[ApiProperty(required: true, description: 'Authenticator app set up for the office')]
        public bool $secondFactor,
        #[ApiProperty(required: true, description: 'Roles per site (from the site list)')]
        public array $siteRoles,
    ) {
    }

    public static function of(UserSummary $user): self
    {
        return new self(
            $user->personId, $user->personnelNumber, $user->firstName, $user->lastName, $user->email, $user->role,
            $user->accessStatus, $user->secondFactor,
            array_map(static fn (array $r): OfficeUserSiteRole => new OfficeUserSiteRole($r['role'], $r['site']), $user->siteRoles),
        );
    }
}
